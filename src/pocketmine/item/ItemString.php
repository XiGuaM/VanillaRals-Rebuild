<?php

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;

class ItemString extends Item {
	/**
	 * ItemString constructor.
	 *
	 * @param int $meta
	 * @param int $count
	 */
	public function __construct($meta = 0, $count = 1){
		$this->block = Block::get(Item::TRIPWIRE);
		parent::__construct(self::STRING, $meta, $count, "String");
	}

}
