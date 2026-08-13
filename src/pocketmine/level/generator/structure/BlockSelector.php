<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure;

use pocketmine\utils\Random;

abstract class BlockSelector {
	protected BlockState $next;

	public function __construct() {
		$this->next = BlockState::AIR();
	}

	abstract public function next(Random $random, int $x, int $y, int $z, bool $hasNext) : void;

	public function getNext() : BlockState {
		return $this->next;
	}
}
