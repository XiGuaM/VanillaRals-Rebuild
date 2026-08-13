<?php

declare(strict_types=1);

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
*/

namespace pocketmine\entity;

use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\level\Level;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;
use function max;
use function min;
use function mt_rand;

class Villager extends Mob implements NPC, Ageable {
	private $pendingZombieConversion = false;
	protected const GROUND_AI = true;
	const PROFESSION_FARMER = 0;
	const PROFESSION_LIBRARIAN = 1;
	const PROFESSION_PRIEST = 2;
	const PROFESSION_BLACKSMITH = 3;
	const PROFESSION_BUTCHER = 4;
	//const PROFESSION_GENERIC = 5;

	const NETWORK_ID = 15;

	const DATA_PROFESSION_ID = 16;

	public $width = 0.6;
	public $length = 0.6;
	public $height = 1.8;

	public function getName() : string{
		return "Villager";
	}

	/**
	 * Villager constructor.
	 */
	public function __construct(Level $level, CompoundTag $nbt){
		if(!isset($nbt->Profession)){
			$nbt->Profession = new ByteTag("Profession", mt_rand(0, 4));
		}

		parent::__construct($level, $nbt);

		$this->setDataProperty(self::DATA_PROFESSION_ID, self::DATA_TYPE_BYTE, $this->getProfession());
	}

	protected function initEntity(){
		parent::initEntity();
		if(!isset($this->namedtag->Profession)){
			$this->setProfession(self::PROFESSION_FARMER);
		}
	}

	protected function registerBehaviors(\pocketmine\entity\ai\behavior\BehaviorScheduler $scheduler) : void{
		$scheduler->add(0, new \pocketmine\entity\ai\behavior\SwimmingBehavior($this));
		$scheduler->add(1, new \pocketmine\entity\ai\behavior\AwarenessBehavior($this));
		$scheduler->add(2, new \pocketmine\entity\ai\behavior\PanicBehavior($this));
		$scheduler->add(7, new \pocketmine\entity\ai\behavior\WanderBehavior($this));
		$scheduler->add(9, new \pocketmine\entity\ai\behavior\SeparationBehavior($this));
	}

	protected function canSwim() : bool{ return true; }

	protected function tickEntityAwareness(int $tick) : void{
		if($tick < $this->threatScanAt) return;
		$this->threatScanAt = $tick + 10 + ($this->getId() % 7);
		$nearest = null;
		$nearestDistance = 64.0;
		foreach($this->getLevel()->getNearbyEntitiesByClass($this->boundingBox->grow(8, 4, 8), Zombie::class, $this) as $entity){
			if($entity->closed || !$entity->isAlive()) continue;
			$distance = $this->distanceSquared($entity);
			if($distance < $nearestDistance){ $nearest = $entity; $nearestDistance = $distance; }
		}
		if($nearest instanceof Zombie){
			if($nearest !== $this->panicFrom) $this->panicGoalUntil = 0;
			$this->panicFrom = $nearest;
			$this->panicUntil = $tick + 35;
		}
	}

	public function spawnTo(Player $player){
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = Villager::NETWORK_ID;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = $this->motionX;
		$pk->speedY = $this->motionY;
		$pk->speedZ = $this->motionZ;
		$pk->yaw = $this->yaw;
		$pk->pitch = $this->pitch;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);

		parent::spawnTo($player);
	}

	/**
	 * Sets the villager profession
	 */
	public function setProfession(int $profession){
		$this->namedtag->Profession = new ByteTag("Profession", $profession);
	}

	public function getProfession() : int{
		$pro = (int) $this->namedtag["Profession"];
		return min(4, max(0, $pro));
	}

	/**
	 * @return bool
	 */
	public function isBaby(){
		return $this->getDataFlag(self::DATA_FLAGS, self::DATA_FLAG_BABY);
	}

	public function kill(){
		if(!$this->isAlive()) return;
		$cause = $this->getLastDamageCause();
		if($cause instanceof EntityDamageByEntityEvent && $cause->getDamager() instanceof Zombie){
			$this->pendingZombieConversion = true;
			Entity::kill();
			return;
		}
		parent::kill();
	}

	public function onUpdate($tick){
		if($this->pendingZombieConversion){
			$level = $this->getLevel();
			$nbt = self::replacementNBT($this);
			$nbt->Profession = new ByteTag("Profession", $this->getProfession());
			$this->close();
			$converted = Entity::createEntity("ZombieVillager", $level, $nbt);
			if($converted instanceof ZombieVillager) $converted->spawnToAll();
			return false;
		}
		return parent::onUpdate($tick);
	}

	public static function replacementNBT(Entity $entity) : CompoundTag{
		$nbt = Entity::createBaseNBT($entity, new \pocketmine\math\Vector3($entity->motionX, $entity->motionY, $entity->motionZ), $entity->yaw, $entity->pitch);
		if($entity->getNameTag() !== "") $nbt->CustomName = new \pocketmine\nbt\tag\StringTag("CustomName", $entity->getNameTag());
		return $nbt;
	}
}
