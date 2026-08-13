<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Facing;
use pocketmine\Player;

class UnpoweredRepeater extends RedstoneDiode {

	protected $id = self::UNPOWERED_REPEATER_BLOCK;

	public function getName() : string {
		return "Unpowered Repeater";
	}

	public function onActivate(Item $item, Player $player = null) {
		if ($this->getDamage() >= 12) {
			$this->setDamage($this->getDamage() - 12);
		} else {
			$this->setDamage($this->getDamage() + 4);
		}
		$this->level->setBlock($this, $this);
		$this->updateAroundDiodeRedstone($this);
		return true;
	}

	public function onUpdate($type) {
		if ($type == Level::BLOCK_UPDATE_SCHEDULED) {
			if ($this->isLocked() || !$this->isSidePowered($this->asVector3(), $this->getInputFace())) {
				return false;
			}
			$this->getLevel()->setBlock($this, new PoweredRepeater($this->getDamage()), true, false);
			$this->updateAroundDiodeRedstone($this);
			return Level::BLOCK_UPDATE_SCHEDULED;
		}
		return false;
	}

	public function isLocked() : bool {
		$face = Facing::rotate($this->getInputFace(), Facing::AXIS_Y, false);
		$block = $this->getSide($face);
		if ($block instanceof RedstoneDiode && $this->getRedstonePower($block, $face)) {
			return true;
		}

		$face = Facing::opposite($face);
		$block = $this->getSide($face);
		if ($block instanceof RedstoneDiode && $this->getRedstonePower($block, $face)) {
			return true;
		}
		return false;
	}

	public function getDelayTime() : int {
		return (intdiv($this->getDamage(), 4) + 1) * 2;
	}

	public function onRedstoneUpdate() {
		if ($this->isLocked()) {
			return;
		}
		if ($this->isSidePowered($this->asVector3(), $this->getInputFace())) {
			$this->level->scheduleUpdate($this, $this->getDelayTime());
		}
	}

	public function getDrops(Item $item) : array{
		return [
			[Item::REPEATER, 0, 1],
		];
	}
}
