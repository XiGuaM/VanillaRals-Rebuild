<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\level\Level;

class PistonHead extends Transparent {

	protected $id = self::PISTON_HEAD;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string {
		return "Piston Head";
	}

	public function onBreak(Item $item) {
		$this->getLevel()->setBlock($this, Block::get(Block::AIR));
		$block = $this->getSide($this->getDamage());
		if ($block instanceof Piston) {
			$this->getLevel()->useBreakOn($block);
		}
		return true;
	}

	public function onUpdate($type) {
		if ($type == Level::BLOCK_UPDATE_NORMAL) {
			$block = $this->getSide($this->getDamage());
			if (!($block instanceof Piston)) {
				$this->getLevel()->useBreakOn($this);
			}
			return Level::BLOCK_UPDATE_NORMAL;
		}
		return false;
	}

	public function getDrops(Item $item) : array {
		return [];
	}
}
