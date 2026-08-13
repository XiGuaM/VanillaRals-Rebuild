<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld\tree;

use pocketmine\utils\Random;

class MegaSpruceTree extends MegaPineTree{

	public function __construct(Random $random){
		parent::__construct($random);
		$this->setLeavesHeight($this->leaves_height + 10);
	}
}
