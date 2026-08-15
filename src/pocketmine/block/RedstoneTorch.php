<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\Player;

class RedstoneTorch extends Torch implements IRedstone {
	use RedstoneTrait;

	protected $id = self::REDSTONE_TORCH;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string {
		return "Redstone Torch";
	}

	public function getLightLevel() : int {
		return 7;
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$below = $this->getSide(Vector3::SIDE_DOWN);

		if(!$target->isTransparent() && $face !== Vector3::SIDE_DOWN){
			$faces = [
				Vector3::SIDE_UP => 5,
				Vector3::SIDE_NORTH => 4,
				Vector3::SIDE_SOUTH => 3,
				Vector3::SIDE_WEST => 2,
				Vector3::SIDE_EAST => 1
			];
			$this->meta = $faces[$face];
			$this->getLevel()->setBlock($block, $this, true, true);
			$this->updateAroundDiodeRedstone($this);
			return true;
		}elseif(!$below->isTransparent() || $below->getId() === self::FENCE || $below->getId() === self::COBBLESTONE_WALL){
			$this->meta = 0;
			$this->getLevel()->setBlock($block, $this, true, true);
			$this->updateAroundDiodeRedstone($this);
			return true;
		}

		return false;
	}

	public function onBreak(Item $item) {
		$this->getLevel()->setBlock($this, Block::get(Block::AIR));
		$this->updateAroundDiodeRedstone($this);
		return true;
	}

	public function onUpdate($type) {
		if($type === Level::BLOCK_UPDATE_NORMAL){
			// 依附方块被挖掉时自动掉落（复用 Torch 的支持面检查）
			return parent::onUpdate($type);
		}
		if ($type == Level::BLOCK_UPDATE_SCHEDULED) {
			if ($this->isSidePowered($this, $this->getFace())) {
				$this->getLevel()->setBlock($this, new UnlitRedstoneTorch($this->getDamage()));
				$this->updateAroundDiodeRedstone($this);
			}
			return Level::BLOCK_UPDATE_SCHEDULED;
		}
		return false;
	}

	public function getFace() : int {
		$face = [
			1 => Facing::WEST,
			2 => Facing::EAST,
			3 => Facing::NORTH,
			4 => Facing::SOUTH,
			5 => Facing::DOWN,
		];
		if (isset($face[$this->getDamage()])) {
			return $face[$this->getDamage()];
		}
		return Facing::DOWN;
	}

	public function getStrongPower(int $face) : int {
		if ($face == Facing::DOWN) {
			return 15;
		}
		return 0;
	}

	public function getWeakPower(int $face) : int {
		if ($face == Facing::opposite($this->getFace())) {
			return 0;
		}
		return 15;
	}

	public function isPowerSource() : bool {
		return true;
	}

	public function onRedstoneUpdate() {
		if ($this->isSidePowered($this, $this->getFace())) {
			$this->level->scheduleUpdate($this, 2);
		}
	}
}
