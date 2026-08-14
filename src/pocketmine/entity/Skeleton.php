<?php

declare(strict_types=1);

/*
 *
 *  _____   _____   __   _   _   _____  __    __  _____
 * /  ___| | ____| |  \ | | | | /  ___/ \ \  / / /  ___/
 * | |     | |__   |   \| | | | | |___   \ \/ /  | |___
 * | |  _  |  __|  | |\   | | | \___  \   \  /   \___  \
 * | |_| | | |___  | | \  | | |  ___| |   / /     ___| |
 * \_____/ |_____| |_|  \_| |_| /_____/  /_/     /_____/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author iTX Technologies
 * @link https://itxtech.org
 *
 */

namespace pocketmine\entity;

use pocketmine\item\Item as ItemItem;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\Player;
use function mt_rand;

class Skeleton extends Monster implements ProjectileSource {
	protected const GROUND_AI = true;
	protected function registerBehaviors(\pocketmine\entity\ai\behavior\BehaviorScheduler $scheduler) : void{
		$scheduler->add(2, new \pocketmine\entity\ai\behavior\AttackBehavior($this));
		$scheduler->add(2, new \pocketmine\entity\ai\behavior\NearestAttackableTargetBehavior($this));
		$scheduler->add(7, new \pocketmine\entity\ai\behavior\WanderBehavior($this));
		$scheduler->add(9, new \pocketmine\entity\ai\behavior\SeparationBehavior($this));
	}
	const NETWORK_ID = 34;

	public $dropExp = [5, 5];

	public function getName() : string{
		return "Skeleton";
	}

	protected function burnsInDaylight() : bool{ return true; }

	protected function tickEntityAttack(int $tick, float $distanceSquared) : bool{
		if($distanceSquared < 25){
			$dx = $this->x - $this->target->x;
			$dz = $this->z - $this->target->z;
			$this->navigateTo(new Vector3($this->x + $dx, $this->y, $this->z + $dz), 0.11, $tick);
		}elseif($distanceSquared > 144 || !$this->navigator()->hasLineOfSight($this->target)){
			$this->navigateTo($this->target, 0.10, $tick);
		}else{
			$this->face($this->target->x - $this->x, $this->target->z - $this->z);
			$this->motionX *= 0.5;
			$this->motionZ *= 0.5;
			if($this->attackCooldown <= 0){
				$this->shootArrow($this->target);
				$this->attackCooldown = 30 + ($this->getId() % 8);
			}
		}
		return true;
	}

	private function shootArrow(Entity $target) : void{
		$dx = $target->x - $this->x;
		$dy = $target->y + $target->getEyeHeight() * 0.65 - ($this->y + $this->getEyeHeight());
		$dz = $target->z - $this->z;
		$horizontal = sqrt($dx * $dx + $dz * $dz);
		if($horizontal <= 0.01) return;
		$speed = 1.35;
		$length = sqrt($dx * $dx + $dy * $dy + $dz * $dz);
		$nbt = new CompoundTag("", [
			new ListTag("Pos", [new DoubleTag("", $this->x), new DoubleTag("", $this->y + $this->getEyeHeight()), new DoubleTag("", $this->z)]),
			new ListTag("Motion", [new DoubleTag("", $dx / $length * $speed), new DoubleTag("", ($dy + $horizontal * 0.08) / $length * $speed), new DoubleTag("", $dz / $length * $speed)]),
			new ListTag("Rotation", [new FloatTag("", $this->yaw), new FloatTag("", $this->pitch)]),
		]);
		$arrow = Entity::createEntity("Arrow", $this->getLevel(), $nbt, $this, false);
		if($arrow instanceof Arrow) $arrow->spawnToAll();
	}

	public function spawnTo(Player $player){
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = Skeleton::NETWORK_ID;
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

		$pk = new MobEquipmentPacket();
		$pk->eid = $this->getId();
		$pk->item = new ItemItem(ItemItem::BOW);
		$pk->slot = 0;
		$pk->selectedSlot = 0;

		$player->dataPacket($pk);
	}

	/**
	 * @return array
	 */
	public function getDrops(){
		$drops = [
			ItemItem::get(ItemItem::ARROW, 0, mt_rand(0, 2))
		];
		$drops[] = ItemItem::get(ItemItem::BONE, 0, mt_rand(0, 2));

		return $drops;
	}
}
