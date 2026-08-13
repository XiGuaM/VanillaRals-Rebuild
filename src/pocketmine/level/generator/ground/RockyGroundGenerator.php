<?php

declare(strict_types=1);

namespace pocketmine\level\generator\ground;

use pocketmine\block\Block;

class RockyGroundGenerator extends GroundGenerator{

	public function __construct(){
		parent::__construct(Block::STONE, Block::STONE);
	}
}
