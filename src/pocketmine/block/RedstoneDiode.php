<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\math\Facing;
use pocketmine\Player;

abstract class RedstoneDiode extends Flowable implements IRedstone {
	use RedstoneTrait;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function canBeActivated() : bool{
		return true;
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$under = $this->getSide(Facing::DOWN);
		if (!$under->isSolid() || $under->isTransparent()) {
			return false;
		}

		$faces = [
			0 => 1,
			1 => 2,
			2 => 3,
			3 => 0
		];
		$this->setDamage($faces[$player instanceof Player ? $player->getDirection() : 0]);
		$this->level->setBlock($this, $this);
		$this->onRedstoneUpdate();
		$this->updateAroundDiodeRedstone($this);
		return true;
	}

	public function onBreak(Item $item) {
		$this->getLevel()->setBlock($this, Block::get(Block::AIR));
		$this->updateAroundDiodeRedstone($this);
		return true;
	}

	public function getInputFace() : int {
		$faces = [
			0 => Facing::SOUTH,
			1 => Facing::WEST,
			2 => Facing::NORTH,
			3 => Facing::EAST
		];
		return $faces[$this->getDamage() % 4];
	}

	public function getOutputFace() : int {
		return Facing::opposite($this->getInputFace());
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
	}
}
