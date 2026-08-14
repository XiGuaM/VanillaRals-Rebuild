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

use pocketmine\event\entity\CreeperPowerEvent;
use pocketmine\level\Explosion;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;

class Creeper extends Monster {
	protected const GROUND_AI = true;
	protected function registerBehaviors(\pocketmine\entity\ai\behavior\BehaviorScheduler $scheduler) : void{
		$scheduler->add(2, new \pocketmine\entity\ai\behavior\AttackBehavior($this));
		$scheduler->add(2, new \pocketmine\entity\ai\behavior\NearestAttackableTargetBehavior($this));
		$scheduler->add(7, new \pocketmine\entity\ai\behavior\WanderBehavior($this));
		$scheduler->add(9, new \pocketmine\entity\ai\behavior\SeparationBehavior($this));
	}
	private $aiFuse = 0;
	const NETWORK_ID = 33;

	const DATA_SWELL = 19;
	const DATA_SWELL_OLD = 20;
	const DATA_SWELL_DIRECTION = 21;

	public $dropExp = [5, 5];

	public function getName() : string{
		return "Creeper";
	}

	public function initEntity(){
		parent::initEntity();

		if(!isset($this->namedtag->powered)){
			$this->setPowered(false);
		}
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_POWERED, $this->isPowered());
	}

	public function setPowered(bool $powered, Lightning $lightning = null){
		if($lightning != null){
			$powered = true;
			$cause = CreeperPowerEvent::CAUSE_LIGHTNING;
		}else $cause = $powered ? CreeperPowerEvent::CAUSE_SET_ON : CreeperPowerEvent::CAUSE_SET_OFF;

		$this->getLevel()->getServer()->getPluginManager()->callEvent($ev = new CreeperPowerEvent($this, $lightning, $cause));

		if(!$ev->isCancelled()){
			$this->namedtag->powered = new ByteTag("powered", $powered ? 1 : 0);
			$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_POWERED, $powered);
		}
	}

	public function isPowered() : bool{
		return (bool) $this->namedtag["powered"];
	}

	protected function onTargetLost() : void{ $this->aiFuse = 0; }

	protected function tickEntityAttack(int $tick, float $distanceSquared) : bool{
		if($distanceSquared <= 16 && $this->navigator()->hasLineOfSight($this->target)){
			++$this->aiFuse;
			$this->setDataProperty(self::DATA_SWELL_DIRECTION, self::DATA_TYPE_INT, 1);
			if($distanceSquared > 6.25) $this->navigateTo($this->target, 0.09, $tick);
			if($this->aiFuse >= 60){
				$explosion = new Explosion($this, $this->isPowered() ? 6 : 3, $this);
				$explosion->explodeA();
				$explosion->explodeB();
				$this->kill();
			}
		}else{
			$this->aiFuse = max(0, $this->aiFuse - 2);
			$this->setDataProperty(self::DATA_SWELL_DIRECTION, self::DATA_TYPE_INT, -1);
			$this->navigateTo($this->target, 0.09, $tick);
		}
		return true;
	}

	public function spawnTo(Player $player){
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = Creeper::NETWORK_ID;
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
}
