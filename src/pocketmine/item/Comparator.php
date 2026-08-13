<?php

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;

class Comparator extends Item {
	/**
	 * Repeater constructor.
	 *
	 * @param int $meta
	 * @param int $count
	 */
	public function __construct($meta = 0, $count = 1){
		$this->block = Block::get(Block::UNPOWERED_COMPARATOR_BLOCK);
		parent::__construct(self::COMPARATOR, $meta, $count, "Comparator");
	}
}
