<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\level\Level;

class PoweredRepeater extends UnpoweredRepeater {

	protected $id = self::POWERED_REPEATER_BLOCK;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string {
		return "Powered Repeater";
	}

	public function onUpdate($type) {
		if ($type == Level::BLOCK_UPDATE_SCHEDULED) {
			if ($this->isLocked() || $this->isSidePowered($this->asVector3(), $this->getInputFace())) {
				return false;
			}
			$this->getLevel()->setBlock($this, new UnpoweredRepeater($this->getDamage()), true, false);
			$this->updateAroundDiodeRedstone($this);
			return Level::BLOCK_UPDATE_SCHEDULED;
		}
		return false;
	}

	public function getStrongPower(int $face) : int {
		return $this->getWeakPower($face);
	}

	public function getWeakPower(int $face) : int {
		if ($face == $this->getInputFace()) {
			return 15;
		}
		return 0;
	}

	public function isPowerSource() : bool {
		return true;
	}

	public function onRedstoneUpdate() {
		if ($this->isLocked()) {
			return;
		}
		if (!$this->isSidePowered($this->asVector3(), $this->getInputFace())) {
			$this->level->scheduleUpdate($this, $this->getDelayTime());
		}
	}
}
