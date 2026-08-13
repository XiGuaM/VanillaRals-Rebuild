<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\level\Level;

class PoweredComparator extends UnpoweredComparator {

	protected $id = self::POWERED_COMPARATOR_BLOCK;

	public function getName() : string {
		return "Powered Comparator";
	}

	public function onUpdate($type) {
		if ($type == Level::BLOCK_UPDATE_SCHEDULED) {
			$comparator = $this->getLevel()->getTile($this);
			$power = $comparator->recalculateOutputPower();
			$comparator->setOutputSignal($power);
			if ($this->getOutputPower() <= 0) {
				$this->getLevel()->setBlock($this, new UnpoweredComparator($this->getDamage()));
			}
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
			return $this->getOutputPower();
		}
		return 0;
	}

	public function isPowerSource() : bool {
		return true;
	}
}
