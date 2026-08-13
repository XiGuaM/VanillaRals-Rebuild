<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\nbt\tag\ByteTag;

class RepeatingCommandBlock extends CommandBlock {

	protected $id = self::REPEATING_COMMAND_BLOCK;

	public function __construct($meta = 0){
		parent::__construct($meta);
	}

	public function getName() : string{
		return "Repeating Command Block";
	}

	protected function createTileNBT(Item $item){
		$nbt = null;
		$nbt->ExecuteOnFirstTick = new ByteTag("ExecuteOnFirstTick", 1);
		return $nbt;
	}
}
