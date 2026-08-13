<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class VillageWell extends VillagePiece {

	public function __construct(?VillageStart $start, int $genDepth, Random $random, int $x, int $z) {
		parent::__construct($start, $genDepth);
		$this->setOrientation($random->nextBoundedInt(4));
		$this->boundingBox = new BoundingBox($x, 64, $z, $x + 5, 78, $z + 5);
	}

	public function getType() : string {
		return "ViW";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		VillagePiecesHelper::generateAndAddRoadPiece($piece, $pieces, $random,
			$this->boundingBox->x0 - 1, $this->boundingBox->y1 - 4, $this->boundingBox->z0 + 1, 2, $this->getGenDepth());
		VillagePiecesHelper::generateAndAddRoadPiece($piece, $pieces, $random,
			$this->boundingBox->x1 + 1, $this->boundingBox->y1 - 4, $this->boundingBox->z0 + 1, 3, $this->getGenDepth());
		VillagePiecesHelper::generateAndAddRoadPiece($piece, $pieces, $random,
			$this->boundingBox->x0 + 1, $this->boundingBox->y1 - 4, $this->boundingBox->z0 - 1, 0, $this->getGenDepth());
		VillagePiecesHelper::generateAndAddRoadPiece($piece, $pieces, $random,
			$this->boundingBox->x0 + 1, $this->boundingBox->y1 - 4, $this->boundingBox->z1 + 1, 1, $this->getGenDepth());
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		if ($this->horizPos < 0) {
			$this->horizPos = $this->getAverageGroundHeight($level, $boundingBox);
			if ($this->horizPos < 0) {
				return true;
			}
			$this->boundingBox->move(0, $this->horizPos - $this->boundingBox->y1 + 3, 0);
		}

		$cobble = $this->getSpecificBlock(new BlockState(BlockIds::COBBLESTONE, 0));
		$fence = $this->getSpecificBlock(new BlockState(BlockIds::FENCE, 0));
		$air = BlockState::AIR();
		$water = new BlockState(BlockIds::FLOWING_WATER, 0);

		$this->generateBox($level, $boundingBox, 1, 0, 1, 4, 12, 4, $cobble, $water, false);
		$this->placeBlock($level, $air, 2, 12, 2, $boundingBox);
		$this->placeBlock($level, $air, 3, 12, 2, $boundingBox);
		$this->placeBlock($level, $air, 2, 12, 3, $boundingBox);
		$this->placeBlock($level, $air, 3, 12, 3, $boundingBox);
		$this->placeBlock($level, $fence, 1, 13, 1, $boundingBox);
		$this->placeBlock($level, $fence, 1, 14, 1, $boundingBox);
		$this->placeBlock($level, $fence, 4, 13, 1, $boundingBox);
		$this->placeBlock($level, $fence, 4, 14, 1, $boundingBox);
		$this->placeBlock($level, $fence, 1, 13, 4, $boundingBox);
		$this->placeBlock($level, $fence, 1, 14, 4, $boundingBox);
		$this->placeBlock($level, $fence, 4, 13, 4, $boundingBox);
		$this->placeBlock($level, $fence, 4, 14, 4, $boundingBox);
		$this->generateBox($level, $boundingBox, 1, 15, 1, 4, 15, 4, $cobble, $cobble, false);

		for ($x = 0; $x <= 5; $x++) {
			for ($z = 0; $z <= 5; $z++) {
				if ($x == 0 || $x == 5 || $z == 0 || $z == 5) {
					$this->placeBlock($level, $cobble, $x, 11, $z, $boundingBox);
					$this->fillAirColumnUp($level, $x, 12, $z, $boundingBox);
				}
			}
		}

		return true;
	}
}
