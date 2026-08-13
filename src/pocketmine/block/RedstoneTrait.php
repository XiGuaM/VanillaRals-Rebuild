<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\utils\RedstoneUtils;
use function array_search;
use function count;
use function max;

trait RedstoneTrait {

	public $level;

	public function updateAroundRedstone(Vector3 $pos, ?int $face = null) {
		$direction = Facing::ALL;
		for ($i = 0, $count = count($direction); $i < $count; ++$i) {
			if ($face != null && $face == $direction[$i]) {
				continue;
			}

			$block = $this->level->getBlock($pos->getSide($direction[$i]));
			if ($block instanceof IRedstone) {
				RedstoneUtils::update($block);
			}
		}
	}

	public function updateAroundDiodeRedstone(Vector3 $pos) {
		$cache = [];
		$direction = Facing::ALL;
		for ($i = 0, $count = count($direction); $i < $count; ++$i) {
			$block = $this->level->getBlock($pos->getSide($direction[$i]));
			if (array_search($block, $cache, true) !== false) {
				continue;
			}
			$cache[] = $block;

			for ($j = 0; $j < $count; ++$j) {
				if (Facing::opposite($direction[$i]) == $direction[$j]) {
					continue;
				}

				$sideBlock = $this->level->getBlock($block->getSide($direction[$j]));
				if (array_search($sideBlock, $cache, true) !== false) {
					continue;
				}
				$cache[] = $sideBlock;
			}
		}

		for ($i = 0, $count = count($cache); $i < $count; ++$i) {
			$block = $cache[$i];
			if ($block instanceof IRedstone) {
				RedstoneUtils::update($block);
			}
		}
	}

	public function getRedstonePower(Vector3 $pos, int $face) : int {
		$block = $this->level->getBlock($pos);
		return RedstoneUtils::isNormalBlock($block) ? $this->getStrongPowered($pos) : RedstoneUtils::getWeakPower($block, $face);
	}

	public function isBlockPowered(Vector3 $pos, ?int $face = null) : bool {
		$direction = Facing::ALL;
		for ($i = 0; $i < count($direction); ++$i) {
			$f = $direction[$i];
			if ($face != null && $face == $f) {
				continue;
			}

			if ($this->getRedstonePower($pos->getSide($f), $f) > 0) {
				return true;
			}
		}
		return false;
	}

	public function isSidePowered(Vector3 $pos, int $face) : bool {
		return $this->getRedstonePower($pos->getSide($face), $face) > 0;
	}

	public function getStrongPowered(Vector3 $pos) : int {
		$power = 0;
		$direction = Facing::ALL;
		for ($i = 0; $i < count($direction); ++$i) {
			$face = $direction[$i];
			$power = max($power, $this->getSideStrongPowered($pos->getSide($face), $face));

			if ($power >= 15) {
				return $power;
			}
		}
		return $power;
	}

	public function getSideStrongPowered(Vector3 $pos, int $face) : int {
		$block = $this->level->getBlock($pos);
		return RedstoneUtils::getStrongPower($block, $face);
	}
}
