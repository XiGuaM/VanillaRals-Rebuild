<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\Player;

class RedstoneLamp extends Solid implements IRedstone {
	use RedstoneTrait;

	protected $id = self::REDSTONE_LAMP;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string {
		return "Redstone Lamp";
	}

	public function getHardness() : float {
		return 0.3;
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		if ($this->isBlockPowered($block)) {
			$this->getLevel()->setBlock($block, new LitRedstoneLamp());
		} else {
			$this->getLevel()->setBlock($block, $this);
		}
		return true;
	}

	public function getDrops(Item $item) : array {
		return [Item::get(self::REDSTONE_LAMP, 0, 1)];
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
		if ($this->isBlockPowered($this)) {
			$this->getLevel()->setBlock($this, new LitRedstoneLamp(), true, false);
		}
	}
}
