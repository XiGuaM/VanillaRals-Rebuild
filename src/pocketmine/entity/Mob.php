<?php

declare(strict_types=1);

namespace pocketmine\entity;

use pocketmine\entity\ai\GroundPathNavigator;
use pocketmine\entity\ai\behavior\BehaviorScheduler;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\Player;
use pocketmine\utils\TextFormat;
use function atan2;
use function cos;
use function deg2rad;
use function floor;
use function max;
use function min;
use function mt_rand;
use function sin;
use function sqrt;

abstract class Mob extends Creature{
	protected const GROUND_AI = false;
	protected $target;
	protected $forcedTargetTicks = 0;
	private $decisionAt = 0;
	private $targetRetryAt = 0;
	protected $attackCooldown = 0;
	private $wanderTarget;
	private $wanderUntil = 0;
	protected $panicFrom;
	protected $panicUntil = 0;
	protected $panicGoal;
	protected $panicGoalUntil = 0;
	private $navigator;
	protected $threatScanAt = 0;
	private $stepAssistTicks = 0;
	private $behaviorScheduler;
	private $lastBehaviorDebug = "";
	private $behaviorDebugOriginalNameTag;

	protected function initEntity(){
		parent::initEntity();
		if($this->supportsGroundAI()){
			$this->behaviorScheduler = new BehaviorScheduler();
			$this->registerBehaviors($this->behaviorScheduler);
		}
	}

	protected function registerBehaviors(BehaviorScheduler $scheduler) : void{
	}

	public function onUpdate($tick){
		$updated = parent::onUpdate($tick);
		if($this->stepAssistTicks > 0 && --$this->stepAssistTicks === 0) $this->stepHeight = 0.0;
		if($this->closed || !$this->isAlive()) return $updated;
		if($this instanceof Monster && $this->server->getDifficulty() === 0){
			$this->close();
			return true;
		}
		if((($tick + $this->getId()) % 20) === 0) $this->behaviorTickEnvironment((int) $tick);
		if($this->isImmobile() || !$this->server->entityAIEnabled || !$this->supportsGroundAI()) return $updated;
		if(!$this->willMove(36)) return true;
		if($this->attackCooldown > 0) --$this->attackCooldown;
		if($this->forcedTargetTicks > 0) --$this->forcedTargetTicks;
		$swimming = $this->canSwim() && $this->insideWater;
		if(!$this->onGround && !$swimming) return true;
		if($this->behaviorScheduler instanceof BehaviorScheduler) $this->behaviorScheduler->tick((int) $tick);
		if(defined('pocketmine\\DEBUG') && \pocketmine\DEBUG >= 5 && (($tick + $this->getId()) % 10) === 0) $this->updateBehaviorDebugTag();
		return true;
	}

	public function attack($damage, EntityDamageEvent $source){
		parent::attack($damage, $source);
		if($source->isCancelled() || !($source instanceof EntityDamageByEntityEvent)) return;
		$damager = $source->getDamager();
		if(!($damager instanceof Entity) || $damager === $this) return;
		if($this instanceof Monster || $this->canRetaliate()){
			$this->target = $damager;
			$this->forcedTargetTicks = 600;
			$this->navigator()->reset();
		}else{
			$this->panicFrom = $damager;
			$this->panicUntil = $this->server->getTick() + mt_rand(70, 130);
			$this->navigator()->reset();
		}
	}

	public function saveNBT(){
		if($this->lastBehaviorDebug !== "" && $this->behaviorDebugOriginalNameTag !== null){
			$this->setNameTag($this->behaviorDebugOriginalNameTag);
			parent::saveNBT();
			$this->setNameTag($this->lastBehaviorDebug);
			return;
		}
		parent::saveNBT();
	}

	public function behaviorTickTargeting(int $tick) : void{
		if($this instanceof Monster || $this->forcedTargetTicks > 0){
			if(!$this->isValidTarget($this->target) || $this->distanceSquared($this->target) > 24 * 24){
				$this->target = null;
				$this->forcedTargetTicks = 0;
				$this->navigator()->reset();
			}

			if($tick >= $this->decisionAt && $tick >= $this->targetRetryAt && $this->forcedTargetTicks <= 0){
				$this->decisionAt = $tick + 6 + ($this->getId() % 5);
				if(!($this->target instanceof Entity)) $this->target = $this->findNearestTarget($this->targetRadius());
			}
		}
	}

	public function behaviorTickAwareness(int $tick) : void{ $this->tickEntityAwareness($tick); }

	public function canUseSwimmingBehavior() : bool{ return $this->canSwim() && $this->insideWater; }

	public function behaviorTickSwimming(int $tick) : void{ $this->motionY = max($this->motionY, 0.12); }

	public function canUseCombatBehavior() : bool{
		return $this->isValidTarget($this->target);
	}

	public function behaviorTickCombat(int $tick) : void{

		if(!($this->target instanceof Entity)){
			$this->onTargetLost();
			return;
		}

		$distanceSquared = $this->distanceSquared($this->target);
		if($this->tickEntityAttack($tick, $distanceSquared)) return;

		if($distanceSquared > $this->meleeRangeSquared()){
			$this->navigateTo($this->target, $this->movementSpeed(), $tick);
			if($this->navigator()->isPersistentlyBlocked()){
				$this->target = null;
				$this->forcedTargetTicks = 0;
				$this->targetRetryAt = $tick + 30 + ($this->getId() % 21);
				$this->navigator()->reset();
			}
		}elseif($this->attackCooldown <= 0 && $this->navigator()->hasLineOfSight($this->target)){
			$this->motionX *= 0.45;
			$this->motionZ *= 0.45;
			$damage = $this->meleeDamage();
			$this->target->attack($damage, new EntityDamageByEntityEvent($this, $this->target, EntityDamageEvent::CAUSE_ENTITY_ATTACK, $damage));
			$this->attackCooldown = $this instanceof Spider ? 12 : 20;
		}
	}

	public function canUsePanicBehavior(int $tick) : bool{
		return $this->panicUntil > $tick && $this->panicFrom instanceof Entity && $this->panicFrom->isAlive();
	}

	public function behaviorTickPanic(int $tick) : void{
		if(!($this->panicGoal instanceof Vector3) || $tick >= $this->panicGoalUntil || $this->distanceSquared($this->panicGoal) < 1.0){
			$this->panicGoal = $this->navigator()->findEscapePoint($this->panicFrom);
			$this->panicGoalUntil = $tick + 24 + ($this->getId() % 9);
			$this->navigator()->reset();
		}
		$this->navigateTo($this->panicGoal, 0.13, $tick);
	}

	public function behaviorTickWander(int $tick) : void{
		if(!($this->wanderTarget instanceof Vector3) || $tick >= $this->wanderUntil || $this->distanceSquared($this->wanderTarget) < 1.0){
			if((($tick + $this->getId()) % 20) !== 0){
				$this->motionX *= 0.55;
				$this->motionZ *= 0.55;
				return;
			}
			$angle = deg2rad((float) mt_rand(-180, 180));
			$distance = mt_rand(2, 7);
			$this->wanderTarget = new Vector3($this->x - sin($angle) * $distance, $this->y, $this->z + cos($angle) * $distance);
			$this->wanderUntil = $tick + mt_rand(35, 95);
			$this->navigator()->reset();
		}
		$this->navigateTo($this->wanderTarget, $this instanceof Monster ? 0.075 : 0.065, $tick);
		if($this->navigator()->isPersistentlyBlocked()){
			$this->wanderTarget = null;
			$this->wanderUntil = $tick + 10;
			$this->navigator()->reset();
		}
	}

	protected function navigateTo(Vector3 $goal, float $speed, int $tick) : void{
		if($this->canSwim() && $this->insideWater){
			$this->swimToward($goal, $speed);
			return;
		}
		$point = $this->navigator()->nextPoint($goal, $tick);
		$dx = $point->x - $this->x;
		$dz = $point->z - $this->z;
		$distance = sqrt($dx * $dx + $dz * $dz);
		if($distance < 0.05){
			$this->motionX *= 0.5;
			$this->motionZ *= 0.5;
			return;
		}
		$this->face($dx, $dz);
		$this->motionX = $dx / $distance * $speed;
		$this->motionZ = $dz / $distance * $speed;
		if($point->y > $this->y + 0.35){
			$jumpSpeed = max(0.16, $speed);
			$this->motionX = $dx / $distance * $jumpSpeed;
			$this->motionZ = $dz / $distance * $jumpSpeed;
			$this->stepHeight = 1.0;
			$this->stepAssistTicks = 4;
		}
	}

	protected function tickEntityAwareness(int $tick) : void{}

	protected function canSwim() : bool{ return false; }

	protected function canRetaliate() : bool{ return $this instanceof Wolf; }

	protected function tickEntityAttack(int $tick, float $distanceSquared) : bool{ return false; }

	protected function onTargetLost() : void{}

	private function swimToward(Vector3 $goal, float $speed) : void{
		$dx = $goal->x - $this->x;
		$dz = $goal->z - $this->z;
		$distance = sqrt($dx * $dx + $dz * $dz);
		if($distance > 0.05){
			$this->face($dx, $dz);
			$this->motionX = $dx / $distance * max(0.075, $speed * 0.82);
			$this->motionZ = $dz / $distance * max(0.075, $speed * 0.82);
		}
		$this->motionY = max($this->motionY, 0.12);
		if($distance <= 0.05) return;
		$frontX = (int) floor($this->x + $dx / $distance * 0.75);
		$frontZ = (int) floor($this->z + $dz / $distance * 0.75);
		$feetY = (int) floor($this->y);
		$front = $this->getLevel()->getBlockAt($frontX, $feetY, $frontZ);
		$head = $this->getLevel()->getBlockAt($frontX, $feetY + 1, $frontZ);
		if($front->isSolid() && !$head->isSolid()) $this->motionY = max($this->motionY, 0.34);
	}

	protected function findNearestTarget(float $radius){
		if($this instanceof PigZombie) return $this->forcedTargetTicks > 0 ? $this->target : null;
		$nearest = null;
		$nearestDistance = $radius * $radius;
		foreach($this->getLevel()->getPlayers() as $player){
			if(!$this->isValidTarget($player) || !$this->canAcquirePlayerTarget($player, $radius)) continue;
			$distance = $this->distanceSquared($player);
			if($distance < $nearestDistance){ $nearest = $player; $nearestDistance = $distance; }
		}
		if($this->hasNearbyEntityTargets()){
			$class = $this->nearbyTargetClass();
			$entities = $class !== null
				? $this->getLevel()->getNearbyEntitiesByClass($this->boundingBox->grow($radius, 5, $radius), $class, $this)
				: $this->getLevel()->getNearbyEntities($this->boundingBox->grow($radius, 5, $radius), $this);
			foreach($entities as $entity){
				if(!$this->isValidTarget($entity) || !$this->canAcquireEntityTarget($entity)) continue;
				$distance = $this->distanceSquared($entity);
				if($distance < $nearestDistance){ $nearest = $entity; $nearestDistance = $distance; }
			}
		}
		return $nearest;
	}

	protected function canAcquirePlayerTarget(Player $player, float $radius) : bool{ return true; }

	protected function hasNearbyEntityTargets() : bool{ return false; }
	protected function nearbyTargetClass(){ return null; }

	protected function canAcquireEntityTarget(Entity $entity) : bool{ return false; }

	protected function findStaringPlayer(float $radius){
		$nearest = null;
		$nearestDistance = $radius * $radius;
		foreach($this->getLevel()->getPlayers() as $player){
			if(!$this->isValidTarget($player)) continue;
			$dx = $this->x - $player->x;
			$dy = $this->y + $this->getEyeHeight() - ($player->y + $player->getEyeHeight());
			$dz = $this->z - $player->z;
			$distance = sqrt($dx * $dx + $dy * $dy + $dz * $dz);
			if($distance <= 0.01 || $distance * $distance >= $nearestDistance) continue;
			$look = $player->getDirectionVector();
			$dot = $look->x * $dx / $distance + $look->y * $dy / $distance + $look->z * $dz / $distance;
			if($dot > 1.0 - 0.025 / $distance && $this->navigator()->hasLineOfSight($player)){
				$nearest = $player;
				$nearestDistance = $distance * $distance;
			}
		}
		return $nearest;
	}

	public function behaviorTickEnvironment(int $tick) : void{
		if((($tick + $this->getId()) % 20) !== 0) return;
		if(!$this->burnsInDaylight()) return;
		$weather = $this->getLevel()->getWeather();
		$exposed = $this->getLevel()->canBlockSeeSky(new Vector3($this->x, $this->y + $this->getEyeHeight(), $this->z));
		if($exposed && ($weather->isRainy() || $weather->isRainyThunder())){
			if($this->isOnFire()) $this->extinguish();
			return;
		}
		$time = $this->getLevel()->getTime() % Level::TIME_FULL;
		if($time >= Level::TIME_SUNSET || !$exposed) return;
		$this->setOnFire(2);
	}

	protected function burnsInDaylight() : bool{ return false; }

	private function isValidTarget($target) : bool{
		if(!($target instanceof Entity) || $target->closed || !$target->isAlive() || $target->getLevel() !== $this->getLevel()) return false;
		if($target instanceof Player) return $target->isConnected() && $target->isSurvival();
		if($this->forcedTargetTicks > 0 && $target === $this->target) return true;
		return $this->canAcquireEntityTarget($target);
	}

	protected function navigator() : GroundPathNavigator{
		if(!($this->navigator instanceof GroundPathNavigator)) $this->navigator = new GroundPathNavigator($this);
		return $this->navigator;
	}

	protected function face(float $dx, float $dz) : void{
		if($dx != 0.0 || $dz != 0.0) $this->yaw = -atan2($dx, $dz) * 180 / M_PI;
	}

	public function behaviorTickSeparation(int $tick) : void{
		if((($tick + $this->getId()) & 3) !== 0) return;
		$checked = 0;
		foreach($this->getLevel()->getNearbyEntities($this->boundingBox->grow(0.12, 0.05, 0.12), $this) as $entity){
			if(!($entity instanceof Living) || $entity->closed || !$entity->isAlive()) continue;
			$dx = $this->x - $entity->x;
			$dz = $this->z - $entity->z;
			$distanceSquared = $dx * $dx + $dz * $dz;
			$minimum = ($this->getWidth() + $entity->getWidth()) * 0.5;
			if($distanceSquared >= $minimum * $minimum) continue;
			if($distanceSquared < 0.0001){
				$angle = deg2rad((float) (($this->getId() * 137 + $entity->getId() * 31) % 360));
				$dx = cos($angle); $dz = sin($angle); $distance = 0.0;
			}else{
				$distance = sqrt($distanceSquared); $dx /= $distance; $dz /= $distance;
			}
			$push = 0.018 + 0.032 * (1.0 - $distance / $minimum);
			$this->motionX += $dx * $push;
			$this->motionZ += $dz * $push;
			if(++$checked >= 4) break;
		}
	}

	private function supportsGroundAI() : bool{ return static::GROUND_AI; }

	private function updateBehaviorDebugTag() : void{
		if(!($this->behaviorScheduler instanceof BehaviorScheduler)) return;
		if($this->behaviorDebugOriginalNameTag === null) $this->behaviorDebugOriginalNameTag = $this->getNameTag();
		$lines = [TextFormat::WHITE . $this->getName() . " #" . $this->getId()];
		foreach($this->behaviorScheduler->getDebugLines() as $line){
			$lines[] = ($line["active"] ? TextFormat::GREEN : TextFormat::GRAY) . $line["priority"] . " " . $line["name"];
		}
		$text = implode("\n", $lines);
		if($text === $this->lastBehaviorDebug) return;
		$this->lastBehaviorDebug = $text;
		$this->setNameTag($text);
		$this->setNameTagVisible(true);
		$this->setNameTagAlwaysVisible(true);
	}

	private function targetRadius() : float{
		return $this instanceof Skeleton ? 14.0 : 16.0;
	}

	private function movementSpeed() : float{
		if($this instanceof Spider || $this instanceof CaveSpider) return 0.13;
		if($this instanceof Silverfish || $this instanceof Endermite) return 0.12;
		return 0.105;
	}

	private function meleeRangeSquared() : float{
		return $this instanceof Spider ? 3.24 : 2.56;
	}

	private function meleeDamage() : float{
		$difficulty = min(3, max(0, (int) $this->server->getDifficulty()));
		if($this instanceof PigZombie) return [0, 5, 9, 13][$difficulty];
		if($this instanceof Enderman) return [0, 4, 7, 10][$difficulty];
		if($this instanceof Spider || $this instanceof CaveSpider) return [0, 2, 2, 3][$difficulty];
		if($this instanceof Silverfish || $this instanceof Endermite) return [0, 1, 1, 2][$difficulty];
		return [0, 3, 4, 6][$difficulty];
	}
}
