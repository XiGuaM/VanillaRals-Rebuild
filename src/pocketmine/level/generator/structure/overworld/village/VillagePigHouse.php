<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class VillagePigHouse extends VillagePiece {

	public function __construct(?VillageStart $start, int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($start, $genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(?VillageStart $start, array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, 0, 0, 0, 9, 7, 11, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($start, $genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "ViPH";
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		if ($this->horizPos < 0) {
			$this->horizPos = $this->getAverageGroundHeight($level, $boundingBox);
			if ($this->horizPos < 0) {
				return true;
			}
			$this->boundingBox->move(0, $this->horizPos - $this->boundingBox->y1 + 6, 0);
		}

		$cobble = $this->getSpecificBlock(new BlockState(BlockIds::COBBLESTONE, 0));
		$stairsN = $this->getSpecificBlock(new BlockState(BlockIds::WOOD_STAIRS, 0));
		$stairsS = $this->getSpecificBlock(new BlockState(BlockIds::WOOD_STAIRS, 1));
		$stairsW = $this->getSpecificBlock(new BlockState(BlockIds::WOOD_STAIRS, 2));
		$planks = $this->getSpecificBlock(new BlockState(BlockIds::PLANKS, 0));
		$log = $this->getSpecificBlock(new BlockState(BlockIds::LOG, 0));
		$fence = $this->getSpecificBlock(new BlockState(BlockIds::FENCE, 0));
		$glassPane = new BlockState(BlockIds::GLASS_PANE, 0);
		$dirt = new BlockState(BlockIds::DIRT, 0);
		$doubleStoneSlab = new BlockState(BlockIds::DOUBLE_SLAB, 0);
		$brownCarpet = new BlockState(BlockIds::CARPET, 12);
		$air = BlockState::AIR();

		$this->generateBox($level, $boundingBox, 1, 1, 1, 7, 4, 4, $air, $air, false);
		$this->generateBox($level, $boundingBox, 2, 1, 6, 8, 4, 10, $air, $air, false);
		$this->generateBox($level, $boundingBox, 2, 0, 6, 8, 0, 10, $dirt, $dirt, false);
		$this->placeBlock($level, $cobble, 6, 0, 6, $boundingBox);
		$this->generateBox($level, $boundingBox, 2, 1, 6, 2, 1, 10, $fence, $fence, false);
		$this->generateBox($level, $boundingBox, 8, 1, 6, 8, 1, 10, $fence, $fence, false);
		$this->generateBox($level, $boundingBox, 3, 1, 10, 7, 1, 10, $fence, $fence, false);
		$this->generateBox($level, $boundingBox, 1, 0, 1, 7, 0, 4, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 0, 0, 0, 0, 3, 5, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 8, 0, 0, 8, 3, 5, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 1, 0, 0, 7, 1, 0, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 1, 0, 5, 7, 1, 5, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 1, 2, 0, 7, 3, 0, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 1, 2, 5, 7, 3, 5, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 0, 4, 1, 8, 4, 1, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 0, 4, 4, 8, 4, 4, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 0, 5, 2, 8, 5, 3, $planks, $planks, false);
		$this->placeBlock($level, $planks, 0, 4, 2, $boundingBox);
		$this->placeBlock($level, $planks, 0, 4, 3, $boundingBox);
		$this->placeBlock($level, $planks, 8, 4, 2, $boundingBox);
		$this->placeBlock($level, $planks, 8, 4, 3, $boundingBox);

		for ($i = -1; $i <= 2; $i++) {
			for ($x = 0; $x <= 8; $x++) {
				$this->placeBlock($level, $stairsN, $x, 4 + $i, $i, $boundingBox);
				$this->placeBlock($level, $stairsS, $x, 4 + $i, 5 - $i, $boundingBox);
			}
		}

		$this->placeBlock($level, $log, 0, 2, 1, $boundingBox);
		$this->placeBlock($level, $log, 0, 2, 4, $boundingBox);
		$this->placeBlock($level, $log, 8, 2, 1, $boundingBox);
		$this->placeBlock($level, $log, 8, 2, 4, $boundingBox);
		$this->placeBlock($level, $glassPane, 0, 2, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 0, 2, 3, $boundingBox);
		$this->placeBlock($level, $glassPane, 8, 2, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 8, 2, 3, $boundingBox);
		$this->placeBlock($level, $glassPane, 2, 2, 5, $boundingBox);
		$this->placeBlock($level, $glassPane, 3, 2, 5, $boundingBox);
		$this->placeBlock($level, $glassPane, 5, 2, 0, $boundingBox);
		$this->placeBlock($level, $glassPane, 6, 2, 5, $boundingBox);
		$this->placeBlock($level, $fence, 2, 1, 3, $boundingBox);
		$this->placeBlock($level, $brownCarpet, 2, 2, 3, $boundingBox);
		$this->placeBlock($level, $planks, 1, 1, 4, $boundingBox);
		$this->placeBlock($level, $stairsN, 2, 1, 4, $boundingBox);
		$this->placeBlock($level, $stairsW, 1, 1, 3, $boundingBox);
		$this->generateBox($level, $boundingBox, 5, 0, 1, 7, 0, 3, $doubleStoneSlab, $doubleStoneSlab, false);
		$this->placeBlock($level, $doubleStoneSlab, 6, 1, 1, $boundingBox);
		$this->placeBlock($level, $doubleStoneSlab, 6, 1, 2, $boundingBox);
		$this->placeBlock($level, $air, 2, 1, 0, $boundingBox);
		$this->placeBlock($level, $air, 2, 2, 0, $boundingBox);
		$this->placeTorch($level, 0, 2, 3, 1, $boundingBox);
		$this->placeDoor($level, $boundingBox, $random, 2, 1, 0, 0);

		if ($this->getBlock($level, 2, 0, -1, $boundingBox)->equals($air) &&
			!$this->getBlock($level, 2, -1, -1, $boundingBox)->equals($air)) {
			$this->placeBlock($level, $stairsN, 2, 0, -1, $boundingBox);
			if ($this->getBlock($level, 2, -1, -1, $boundingBox)->getId() === BlockIds::GRASS_PATH) {
				$this->placeBlock($level, new BlockState(BlockIds::GRASS, 0), 2, -1, -1, $boundingBox);
			}
		}

		$this->placeBlock($level, $air, 6, 1, 5, $boundingBox);
		$this->placeBlock($level, $air, 6, 2, 5, $boundingBox);
		$this->placeTorch($level, 1, 6, 3, 4, $boundingBox);
		$this->placeDoor($level, $boundingBox, $random, 6, 1, 5, 1);

		for ($x = 0; $x < 9; $x++) {
			for ($z = 0; $z < 5; $z++) {
				$this->fillAirColumnUp($level, $x, 7, $z, $boundingBox);
				$this->fillColumnDown($level, $cobble, $x, -1, $z, $boundingBox);
			}
		}

		return true;
	}
}
