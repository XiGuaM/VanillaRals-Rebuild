<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\utils\Random;

class VillageRoad extends VillagePiece {

	public function __construct(?VillageStart $start, int $genDepth) {
		parent::__construct($start, $genDepth);
	}

	public function getType() : string {
		return "ViR";
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		return true;
	}
}
