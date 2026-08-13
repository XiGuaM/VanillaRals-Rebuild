<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\Player;

class DaylightDetectorInverted extends DaylightDetector {

	protected $id = self::DAYLIGHT_SENSOR_INVERTED;

	public function onActivate(Item $item, Player $player = null) {
		$this->getLevel()->setBlock($this, new DaylightDetector(), true, true);
		$this->getLevel()->getBlock($this)->updatePower();
		return true;
	}
}
