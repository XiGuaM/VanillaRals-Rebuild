<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\block\BlockIds;
use pocketmine\level\generator\structure\BlockSelector;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\utils\Random;

class StrongholdSmoothStoneSelector extends BlockSelector {

	public function next(Random $random, int $x, int $y, int $z, bool $hasNext) : void {
		if ($hasNext) {
			$chance = $random->nextBoundedInt(100);
			if ($chance < 20) {
				$this->next = new BlockState(BlockIds::STONE_BRICKS, 2);
			} elseif ($chance < 50) {
				$this->next = new BlockState(BlockIds::STONE_BRICKS, 1);
			} elseif ($chance < 55) {
				$this->next = new BlockState(BlockIds::MONSTER_EGG_BLOCK, 2);
			} else {
				$this->next = new BlockState(BlockIds::STONE_BRICKS, 0);
			}
		} else {
			$this->next = BlockState::AIR();
		}
	}
}
