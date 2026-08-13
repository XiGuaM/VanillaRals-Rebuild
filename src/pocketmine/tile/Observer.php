<?php

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\level\Level;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;

class Observer extends Tile {

	private $runtimeId;

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);
		if (isset($this->namedtag->runtimeId)) {
			$this->runtimeId = $this->namedtag->runtimeId->getValue();
		}
	}

	public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->runtimeId = new IntTag("runtimeId", $this->runtimeId);
	}

	public function getSideRuntimeId() : ?int {
		return $this->runtimeId;
	}

	public function setSideRuntimeId(int $runtimeId) {
		$this->runtimeId = $runtimeId;
	}
}
