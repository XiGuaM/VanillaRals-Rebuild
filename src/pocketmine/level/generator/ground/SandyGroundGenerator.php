<?php

declare(strict_types=1);

namespace pocketmine\level\generator\ground;

use pocketmine\block\Block;

class SandyGroundGenerator extends GroundGenerator{

	public function __construct(){
		parent::__construct(Block::SAND, Block::SAND);
	}
}
