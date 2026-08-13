<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\level\Level;

class UnlitRedstoneTorch extends RedstoneTorch {

	protected $id = self::UNLIT_REDSTONE_TORCH;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string {
		return "Unlit Redstone Torch";
	}

	public function getLightLevel() : int {
		return 0;
	}

	public function onUpdate($type) {
		if ($type == Level::BLOCK_UPDATE_SCHEDULED) {
			if (!$this->isSidePowered($this, $this->getFace())) {
				$this->getLevel()->setBlock($this, new RedstoneTorch($this->getDamage()));
				$this->updateAroundDiodeRedstone($this);
			}
			return Level::BLOCK_UPDATE_SCHEDULED;
		}
		return false;
	}

	public function getStrongPower(int $face) : int {
		return 0;
	}

	public function getWeakPower(int $face) : int {
		return 0;
	}

	public function isPowerSource() : bool {
		return false;
	}

	public function onRedstoneUpdate() {
		if (!$this->isSidePowered($this, $this->getFace())) {
			$this->level->scheduleUpdate($this, 2);
		}
	}
}
