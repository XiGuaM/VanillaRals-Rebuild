<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld\tree;

use pocketmine\utils\Random;

class TallBirchTree extends BirchTree{

	public function __construct(Random $random){
		parent::__construct($random);
		$this->setHeight($this->height + $random->nextBoundedInt(7));
	}
}
