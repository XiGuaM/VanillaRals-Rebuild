<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\level\Level;

class LitRedstoneLamp extends RedstoneLamp {

	protected $id = self::LIT_REDSTONE_LAMP;

	public function getName() : string {
		return "Lit Redstone Lamp";
	}

	public function getLightLevel() : int {
		return 15;
	}

	public function onRedstoneUpdate() {
		if (!$this->isBlockPowered($this)) {
			$this->level->scheduleUpdate($this, 8);
		}
	}

	public function onUpdate($type) {
		if ($type == Level::BLOCK_UPDATE_SCHEDULED) {
			if (!$this->isBlockPowered($this)) {
				$this->getLevel()->setBlock($this, new RedstoneLamp(), true, false);
			}
			return Level::BLOCK_UPDATE_SCHEDULED;
		}
		return false;
	}
}
