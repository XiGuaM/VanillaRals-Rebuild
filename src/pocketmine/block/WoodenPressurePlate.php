<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Tool;
use function count;

class WoodenPressurePlate extends PressurePlate {
	protected $id = self::WOODEN_PRESSURE_PLATE;

	public function getName() : string{
		return "Wooden Pressure Plate";
	}

	public function getToolType() {
		return Tool::TYPE_AXE;
	}

	public function computeDamage() : int {
		$count = count($this->level->getNearbyEntities($this->bb()));
		return $count > 0 ? 1 : 0;
	}

	public function getDelay() : int {
		return 20;
	}

	public function getOnSoundExtraData() : int {
		return 2583;
	}

	public function getOffSoundExtraData() : int {
		return 257;
	}
}
