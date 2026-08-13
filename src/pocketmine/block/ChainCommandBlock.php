<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\nbt\tag\ByteTag;

class ChainCommandBlock extends CommandBlock {

	protected $id = self::CHAIN_COMMAND_BLOCK;

	public function __construct($meta = 0){
		parent::__construct($meta);
	}

	public function getName() : string{
		return "Chain Command Block";
	}

	protected function createTileNBT(Item $item){
		$nbt = null;
		$nbt->auto = new ByteTag("auto", 1);
		return $nbt;
	}
}
