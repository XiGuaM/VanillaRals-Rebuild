<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld\tree;

use pocketmine\utils\Random;

class BigTree extends BigOakTree{

	/**
	 * Initializes this tree with a random height, preparing it to attempt to generate.
	 *
	 * @param Random the PRNG
	 * @param delegate the BlockStateDelegate used to check for space and to fill wood and leaf
	 *     blocks
	 */
	public function __construct(Random $random){
		parent::__construct($random);
		$this->setMaxLeafDistance(4);
	}
}
