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

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;
use function max;
use function min;
use function mt_rand;

class ZombieVillager extends Zombie {
	const NETWORK_ID = 44;

	public $width = 1.031;
	public $length = 0.891;
	public $height = 2.125;
	private $conversionTicks = 0;

	public function __construct(Level $level, CompoundTag $nbt){
		if(!isset($nbt->Profession)) $nbt->Profession = new ByteTag("Profession", 0);
		if(isset($nbt->ConversionTime)) $this->conversionTicks = max(0, (int) $nbt["ConversionTime"]);
		parent::__construct($level, $nbt);
		$this->setDataProperty(self::DATA_VARIANT, self::DATA_TYPE_INT, $this->getProfession());
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_CONVERTING, $this->conversionTicks > 0);
	}

	public function initEntity(){
		$this->setMaxHealth(20);
		parent::initEntity();
	}

	public function getName() : string{
		return "Zombie Villager";
	}

	public function getProfession() : int{
		return min(4, max(0, (int) $this->namedtag["Profession"]));
	}

	public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->Profession = new ByteTag("Profession", $this->getProfession());
		if($this->conversionTicks > 0) $this->namedtag->ConversionTime = new IntTag("ConversionTime", $this->conversionTicks);
		else unset($this->namedtag->ConversionTime);
	}

	public function onInteract(Player $player){
		$item = $player->getInventory()->getItemInHand();
		if($this->conversionTicks > 0 || !$this->hasEffect(Effect::WEAKNESS) || $item->getId() !== Item::GOLDEN_APPLE) return false;
		if(!$player->isCreative()){
			$item->setCount($item->getCount() - 1);
			$player->getInventory()->setItemInHand($item->getCount() > 0 ? $item : Item::get(Item::AIR));
		}
		$this->removeEffect(Effect::WEAKNESS);
		$this->startConversion();
		return true;
	}

	public function startConversion(?int $ticks = null) : void{
		$this->conversionTicks = $ticks ?? mt_rand(2400, 6000);
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_CONVERTING, true);
		$this->scheduleUpdate();
	}

	public function getConversionTicks() : int{
		return $this->conversionTicks;
	}

	public function onUpdate($tick){
		$updated = parent::onUpdate($tick);
		if($this->closed || $this->conversionTicks <= 0) return $updated;
		if(--$this->conversionTicks === 0) $this->finishConversion();
		return true;
	}

	private function finishConversion() : void{
		$level = $this->getLevel();
		$nbt = Villager::replacementNBT($this);
		$nbt->Profession = new ByteTag("Profession", $this->getProfession());
		$villager = Entity::createEntity("Villager", $level, $nbt);
		if($villager instanceof Villager){
			$this->close();
			$villager->spawnToAll();
		}else{
			$this->conversionTicks = 1;
		}
	}

	public function spawnTo(Player $player){
		$pk = new AddEntityPacket();
		$pk->type = ZombieVillager::NETWORK_ID;
		$pk->eid = $this->getId();
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = $this->motionX;
		$pk->speedY = $this->motionY;
		$pk->speedZ = $this->motionZ;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);

		Entity::spawnTo($player);
	}
}
