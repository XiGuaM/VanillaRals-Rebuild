<?php

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\block\Block;
use pocketmine\block\PoweredComparator;
use pocketmine\block\RedstoneDiode;
use pocketmine\block\RedstoneWire;
use pocketmine\block\UnpoweredComparator;
use pocketmine\level\Level;
use pocketmine\math\Facing;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\utils\RedstoneUtils;
use function count;
use function max;
use function min;

class Comparator extends Tile {

	protected $outputSignal = 0;

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);
		if (isset($this->namedtag->outputSignal)) {
			$this->outputSignal = $this->namedtag->outputSignal->getValue();
		}
		$this->scheduleUpdate();
	}

	public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->outputSignal = new IntTag("outputSignal", $this->outputSignal);
	}

	public function onUpdate(){
		if ($this->closed) {
			return false;
		}

		if (!$this->hasSideUtility()) {
			return true;
		}

		$power = $this->recalculateOutputPower();
		$this->setOutputSignal($power);

		$block = $this->getBlock();
		if ($block->getId() == Block::UNPOWERED_COMPARATOR_BLOCK && $power > 0) {
			$this->getLevel()->setBlock($this, new PoweredComparator($block->getDamage()));
		} elseif ($block->getId() == Block::POWERED_COMPARATOR_BLOCK && $power == 0) {
			$this->getLevel()->setBlock($this, new UnpoweredComparator($block->getDamage()));
		}
		$this->getBlock()->updateAroundDiodeRedstone($this);
		return true;
	}

	public function getOutputSignal() : int {
		return $this->outputSignal;
	}

	public function setOutputSignal(int $signal) {
		$this->outputSignal = $signal;
	}

	protected function hasSideUtility() : bool {
		$block = $this->getBlock();
		if ($block->getId() == 0) {
			return false;
		}
		$sideBlock = $block->getSide($block->getInputFace());
		$tile = $this->getLevel()->getTile($sideBlock);
		if ($tile instanceof Container) {
			return true;
		}

		$id = $sideBlock->getId();
		if ($id == 92 || $id == 199) {
			return true;
		}

		if (RedstoneUtils::isNormalBlock($sideBlock)) {
			$sideBlock = $sideBlock->getSide($block->getInputFace());
			$tile = $this->getLevel()->getTile($sideBlock);
			if ($tile instanceof Container) {
				return true;
			}

			$id = $sideBlock->getId();
			if ($id == 92 || $id == 199) {
				return true;
			}
		}

		return false;
	}

	public function recalculateOutputPower() : int {
		$block = $this->getBlock();
		$power = $block->getRedstonePower($this->getSide($block->getInputFace()), $block->getInputFace());
		$power = max($power, $this->recalculateSideUtilityPower());

		$sidePower = 0;
		$face = Facing::rotate($block->getInputFace(), Facing::AXIS_Y, false);
		$side = $block->getSide($face);
		if ($side instanceof RedstoneDiode || $side instanceof RedstoneWire) {
			$sidePower = max($sidePower, $side->getWeakPower($face));
		}

		$face = Facing::opposite($face);
		$side = $block->getSide($face);
		if ($side instanceof RedstoneDiode || $side instanceof RedstoneWire) {
			$sidePower = max($sidePower, $side->getWeakPower($face));
		}

		$p = 0;
		if ($block->isComparisonMode()) {
			if ($power >= $sidePower) {
				$p = $power;
			}
		} else {
			if ($power - $sidePower > 0) {
				$p = $power - $sidePower;
			}
		}

		return $p;
	}

	protected function recalculateSideUtilityPower() : int {
		$block = $this->getBlock();
		$sideBlock = $block->getSide($block->getInputFace());
		$power = $this->recalculateUtilityPower($sideBlock);
		if ($power > 0) {
			return $power;
		}

		if (RedstoneUtils::isNormalBlock($sideBlock)) {
			$sideBlock = $sideBlock->getSide($block->getInputFace());
			$power = $this->recalculateUtilityPower($sideBlock);//recalculateBlockPower???
		}

		return $power;
	}

	protected function recalculateUtilityPower(Block $block) : int {
		$tile = $this->getLevel()->getTile($block);
		if ($tile instanceof Container) {
			$inventory = $tile->getInventory();
			if (count($inventory->getContents()) == 0) {
				return 0;
			}

			$stack = 0;
			for ($i = 0; $i < $inventory->getSize(); ++$i) {
				$item = $inventory->getItem($i);
				if ($item->getId() == 0) {
					continue;
				}

				$stack += $item->getCount() / $item->getMaxStackSize();
			}

			return 1 + ($stack / $inventory->getSize()) * 14;
		}

		if ($tile instanceof ItemFrame) {
			if ($tile->getItem()->getId() == 0) {
				return 0;
			}
			return $tile->getItemRotation() + 1;
		}

		if ($tile instanceof CommandBlock) {
			return min($tile->getSuccessCount(), 0xf);
		}

		if ($block->getId() == 92) {
			return (7 - $block->getDamage()) * 2;
		}
		return 0;
	}
}
