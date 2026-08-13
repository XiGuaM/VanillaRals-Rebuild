<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Facing;
use pocketmine\Player;
use pocketmine\utils\RedstoneUtils;
use function array_diff;
use function array_values;
use function count;
use function max;

class RedstoneWire extends Flowable implements IRedstone {
	use RedstoneTrait;

	protected $id = self::REDSTONE_WIRE;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string {
		return "Redstone Wire";
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$under = $this->getSide(Facing::DOWN);
		if ($under instanceof Stair) {
			if ($under->getDamage() < 4) {
				return false;
			}
		} elseif ($under instanceof Slab) {
			if ($under->getDamage() < 8) {
				return false;
			}
		} elseif (!$under->isSolid() || $under->isTransparent()) {
			return false;
		}

		$power = 0;
		$direction = Facing::ALL;
		$pos = $this->asVector3();
		for ($i = 0; $i < count($direction); ++$i) {
			$power = max($power, $this->getRedstonePower($pos->getSide($direction[$i]), $direction[$i]));
		}

		if ($power > 0) {
			$power--;
		}

		$this->setDamage($power);
		$this->getLevel()->setBlock($block, $this);
		$this->updateAroundDiodeRedstone($this);
		return true;
	}

	public function onBreak(Item $item) {
		$this->getLevel()->setBlock($this, Block::get(Block::AIR));
		$this->updateAroundDiodeRedstone($this);
		return true;
	}

	public function onUpdate($type) {
			if ($type == Level::BLOCK_UPDATE_NORMAL) {
			$this->onRedstoneUpdate();
			$under = $this->getSide(Facing::DOWN);
			if ($under instanceof Stair) {
				if ($under->getDamage() >= 4) {
					return false;
				}
			} elseif ($under instanceof Slab) {
				if ($under->getDamage() >= 8) {
					return false;
				}
			} elseif ($under->isSolid() && !$under->isTransparent()) {
				return false;
			}
			$this->level->useBreakOn($this);
			return Level::BLOCK_UPDATE_NORMAL;
		}
		return false;
	}

	public function getStrongPower(int $face) : int {
		return $this->getWeakPower($face);
	}

	public function getWeakPower(int $face) : int {
		if ($face == Facing::UP) {
			return $this->getDamage();
		}
		if ($this->getSide(Facing::opposite($face)) instanceof RedstoneDiode) {
			return $this->getDamage();
		}
		$direction = Facing::HORIZONTAL;
		$direction = array_diff($direction, [$face, Facing::opposite($face)]);
		$direction = array_values($direction);
		for ($i = 0; $i < count($direction); ++$i) {
			$side = $this->getSide($direction[$i]);
			if (RedstoneUtils::isPowerSource($side)) {
				return 0;
			} elseif ($side instanceof RedstoneWire || $side instanceof RedstoneDiode) {
				return 0;
			}
		}
		return $this->getDamage();
	}

	public function isPowerSource() : bool {
		return false;
	}

	public function onRedstoneUpdate() {
		$power = 0;

		$direction = Facing::ALL;
		for ($i = 0; $i < count($direction); ++$i) {
			$face = $direction[$i];
			$block = $this->getSide($face);

			if ($block instanceof RedstoneWire) {
				$power = max($power, $block->getDamage() - 1);
			} elseif ($block instanceof RedstoneDiode) {
				if($this->equals($block->getSide($block->getOutputFace())) && $block->isPowerSource()) $power = 15;
			} elseif (RedstoneUtils::isPowerSource($block)) {
				$power = max($power, RedstoneUtils::getWeakPower($block, $face));
			} elseif (RedstoneUtils::isNormalBlock($block)) {
				for ($j = 0; $j < count($direction); ++$j) {
					$side = $direction[$j];
					if ($side == Facing::opposite($face)) {
						continue;
					}
					$sideBlock = $block->getSide($side);
					if (RedstoneUtils::isPowerSource($sideBlock)) {
						$power = max($power, $sideBlock->getStrongPower($side));
					}
				}
			} elseif ($block->isTransparent()) {
				if ($face == Facing::UP) {
					$horizontal = Facing::HORIZONTAL;
					for ($j = 0; $j < count($horizontal); ++$j) {
						$side = $horizontal[$j];
						$sideBlock = $block->getSide($side);
						if ($sideBlock instanceof RedstoneWire) {
							$power = max($power, $sideBlock->getDamage() - 1);
						}
					}
				} elseif ($face != Facing::DOWN) {
					$sideBlock = $block->getSide(Facing::DOWN);
					if ($sideBlock instanceof RedstoneWire) {
						$power = max($power, $sideBlock->getDamage() - 1);
					}
				}
			}
		}

		if ($this->getDamage() != $power) {
			$this->setDamage($power);
			$this->level->setBlock($this, $this, true, false);

			$this->updateAroundRedstone($this);
			$direction = Facing::ALL;
			for ($i = 0; $i < count($direction); ++$i) {
				$this->updateAroundRedstone($this->asVector3()->getSide($direction[$i]));
			}
		}
	}

	public function getDrops(Item $item) : array{
		return [
			[Item::REDSTONE, 0, 1],
		];
	}
}
