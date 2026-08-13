<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld\tree;

use pocketmine\block\Block;

class RedMushroomTree extends BrownMushroomTree{

	protected function getType(){
		return Block::RED_MUSHROOM_BLOCK;
	}
}
