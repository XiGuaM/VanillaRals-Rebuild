<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Facing;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\Player;

abstract class Button extends Transparent implements IRedstone {
	use RedstoneTrait;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function canBeActivated() : bool{
		return true;
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$this->setDamage($face);

		$side = $this->getSide($this->getFace());
		if ($side instanceof Stair) {
			if ($side->getDamage() >= 4 && $face != Facing::UP) {
				return false;
			} elseif ($side->getDamage() < 4) {
				return false;
			}
		} elseif ($side instanceof Slab) {
			if ($side->getDamage() < 8 && $face != Facing::DOWN) {
				return false;
			} elseif ($side->getDamage() >= 8 && $face != Facing::UP) {
				return false;
			}
		} elseif (!$side->isSolid() || $side->isTransparent()) {
			return false;
		}
		return $this->level->setBlock($this, $this);
	}

	public function onBreak(Item $item) {
		$this->getLevel()->setBlock($this, Block::get(Block::AIR));
		$this->updateAroundRedstone($this);
		$this->updateAroundRedstone($this->asVector3()->getSide($this->getFace()));
		return true;
	}

	public function onActivate(Item $item, Player $player = null) {
		if ($this->isPowerSource()) {
			return true;
		}
		$this->setDamage($this->getDamage() + 8);
		$this->level->setBlock($this, $this);
		$this->level->broadcastLevelSoundEvent($this->add(0.5, 0.5, 0.5), LevelSoundEventPacket::SOUND_POWER_ON);
		$this->updateAroundRedstone($this);
		$this->updateAroundRedstone($this->asVector3()->getSide($this->getFace()));

		$this->level->scheduleUpdate($this, $this->getActivateTime());
		return true;
	}

	public function onUpdate($type) {
		if ($type == Level::BLOCK_UPDATE_NORMAL) {
			$damage = $this->getDamage();
			$side = $this->getSide($this->getFace());
			if ($side instanceof Stair) {
				if ($side->getDamage() >= 4 && $this->getFace() == Facing::DOWN) {
					return false;
				}
			} elseif ($side instanceof Slab) {
				if ($side->getDamage() < 8 && $this->getFace() == Facing::UP) {
					return false;
				} elseif ($side->getDamage() >= 8 && $this->getFace() == Facing::DOWN) {
					return false;
				}
			} elseif ($side->isSolid() && !$side->isTransparent()) {
				return false;
			}
			$this->level->useBreakOn($this);
			return Level::BLOCK_UPDATE_NORMAL;
		} elseif ($type == Level::BLOCK_UPDATE_SCHEDULED) {
			if (!$this->isPowerSource()) {
				return false;
			}
			$this->setDamage($this->getDamage() - 8);
			$this->level->setBlock($this, $this);
			$this->level->broadcastLevelSoundEvent($this->add(0.5, 0.5, 0.5), LevelSoundEventPacket::SOUND_POWER_OFF);
			$this->updateAroundRedstone($this);
			$this->updateAroundRedstone($this->asVector3()->getSide($this->getFace()));
			return Level::BLOCK_UPDATE_SCHEDULED;
		}
		return false;
	}

	public function getVariantBitmask(){
		return 5;
	}

	public function isSolid() : bool {
		return false;
	}

	public function canPassThrough() : bool {
		return true;
	}

	public function getFace() : int {
		$damage = $this->getDamage();
		if ($damage >= 8) {
			$damage -= 8;
		}
		return Facing::opposite($damage);
	}

	public abstract function getActivateTime() : int;

	public function getStrongPower(int $face) : int {
		return $this->isPowerSource() ? 15 : 0;
	}

	public function getWeakPower(int $face) : int {
		return $this->isPowerSource() ? 15 : 0;
	}

	public function isPowerSource() : bool {
		return $this->getDamage() >= 8;
	}

	public function onRedstoneUpdate() {
	}
}
