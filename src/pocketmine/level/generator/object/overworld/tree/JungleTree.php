<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld\tree;

use pocketmine\block\Block;
use pocketmine\block\Leaves;
use pocketmine\block\Wood;
use pocketmine\utils\Random;

class JungleTree extends GenericTree{

	/**
	 * Initializes this tree with a random height, preparing it to attempt to generate.
	 */
	public function __construct(Random $random){
		parent::__construct($random);
		$this->setHeight($random->nextBoundedInt(7) + 4);
		$this->setType(Block::LOG, Block::LEAVES, Wood::JUNGLE, Leaves::JUNGLE);
	}
}
