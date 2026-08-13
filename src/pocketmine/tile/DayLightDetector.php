<?php

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\block\DaylightDetector as BlockDaylightDetector;
use pocketmine\block\DaylightDetectorInverted;
use pocketmine\level\Level;
use pocketmine\nbt\tag\CompoundTag;

class DayLightDetector extends Tile {

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);
		$this->scheduleUpdate();
	}

	public function onUpdate() {
		if ($this->isClosed()) {
			return false;
		}

		$time = $this->getLevel()->getTime();
		if ($time % 20 != 0) {
			return true;
		}

		$block = $this->getBlock();
		if (!($block instanceof BlockDaylightDetector)) {
			return false;
		}
		$block->updatePower();
		return true;
	}

	public function getPower() {
		$time = $this->getLevel()->getTime();
		$power = $this->getTimePower($time);
		$power -= (15 - $this->getLevel()->getSkyLightReduction() - $this->getLevel()->getRealBlockSkyLightAt($this->getX(), $this->getY(), $this->getZ()));
		$power -= (15 - $this->getLevel()->getSkyLightReduction() - $this->getLevel()->getBlockSkyLightAt($this->getX(), $this->getY(), $this->getZ()));

		if ($this->getBlock() instanceof DaylightDetectorInverted) {
			$power = 15 - $power;
		}

		return $power;
	}

	private function getTimePower(int $time) : int {
		$power = 0;
		if ($time >= 23960) {
			$power = 7;
		} elseif ($time >= 23780) {
			$power = 6;
		} elseif ($time >= 23540) {
			$power = 5;
		} elseif ($time >= 23300) {
			$power = 4;
		} elseif ($time >= 23080) {
			$power = 3;
		} elseif ($time >= 22800) {
			$power = 2;
		} elseif ($time >= 22340) {
			$power = 1;
		} elseif ($time >= 13680) {
			$power = 0;
		} elseif ($time >= 13220) {
			$power = 1;
		} elseif ($time >= 12940) {
			$power = 2;
		} elseif ($time >= 12720) {
			$power = 3;
		} elseif ($time >= 12480) {
			$power = 4;
		} elseif ($time >= 12240) {
			$power = 5;
		} elseif ($time >= 12040) {
			$power = 6;
		} elseif ($time >= 11840) {
			$power = 7;
		} elseif ($time >= 11480) {
			$power = 8;
		} elseif ($time >= 11080) {
			$power = 9;
		} elseif ($time >= 10640) {
			$power = 10;
		} elseif ($time >= 10140) {
			$power = 11;
		} elseif ($time >= 9560) {
			$power = 12;
		} elseif ($time >= 8840) {
			$power = 13;
		} elseif ($time >= 7720) {
			$power = 14;
		} elseif ($time >= 4300) {
			$power = 15;
		} elseif ($time >= 3180) {
			$power = 14;
		} elseif ($time >= 2460) {
			$power = 13;
		} elseif ($time >= 1880) {
			$power = 12;
		} elseif ($time >= 1380) {
			$power = 11;
		} elseif ($time >= 940) {
			$power = 10;
		} elseif ($time >= 540) {
			$power = 9;
		} elseif ($time >= 180) {
			$power = 8;
		} else {
			$power = 7;
		}
		return $power;
	}
}
