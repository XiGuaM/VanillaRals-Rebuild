<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class VillageBookHouse extends VillagePiece {

	public function __construct(?VillageStart $start, int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($start, $genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(?VillageStart $start, array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, 0, 0, 0, 9, 9, 6, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($start, $genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "ViBH";
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		if ($this->horizPos < 0) {
			$this->horizPos = $this->getAverageGroundHeight($level, $boundingBox);
			if ($this->horizPos < 0) {
				return true;
			}
			$this->boundingBox->move(0, $this->horizPos - $this->boundingBox->y1 + 8, 0);
		}

		$cobble = $this->getSpecificBlock(new BlockState(BlockIds::COBBLESTONE, 0));
		$stairsN = $this->getSpecificBlock(new BlockState(BlockIds::WOOD_STAIRS, 0));
		$stairsS = $this->getSpecificBlock(new BlockState(BlockIds::WOOD_STAIRS, 1));
		$stairsE = $this->getSpecificBlock(new BlockState(BlockIds::WOOD_STAIRS, 3));
		$planks = $this->getSpecificBlock(new BlockState(BlockIds::PLANKS, 0));
		$cobbleStairsN = $this->getSpecificBlock(new BlockState(BlockIds::COBBLESTONE_STAIRS, 0));
		$fence = $this->getSpecificBlock(new BlockState(BlockIds::FENCE, 0));
		$glassPane = new BlockState(BlockIds::GLASS_PANE, 0);
		$bookshelf = new BlockState(BlockIds::BOOKSHELF, 0);
		$brownCarpet = new BlockState(BlockIds::CARPET, 12);
		$craftingTable = new BlockState(BlockIds::CRAFTING_TABLE, 0);
		$air = BlockState::AIR();

		$this->generateBox($level, $boundingBox, 1, 1, 1, 7, 5, 4, $air, $air, false);
		$this->generateBox($level, $boundingBox, 0, 0, 0, 8, 0, 5, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 5, 0, 8, 5, 5, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 6, 1, 8, 6, 4, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 7, 2, 8, 7, 3, $cobble, $cobble, false);

		for ($i = -1; $i <= 2; $i++) {
			for ($x = 0; $x <= 8; $x++) {
				$this->placeBlock($level, $stairsN, $x, 6 + $i, $i, $boundingBox);
				$this->placeBlock($level, $stairsS, $x, 6 + $i, 5 - $i, $boundingBox);
			}
		}

		$this->generateBox($level, $boundingBox, 0, 1, 0, 0, 1, 5, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 1, 1, 5, 8, 1, 5, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 8, 1, 0, 8, 1, 4, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 2, 1, 0, 7, 1, 0, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 2, 0, 0, 4, 0, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 2, 5, 0, 4, 5, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 8, 2, 5, 8, 4, 5, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 8, 2, 0, 8, 4, 0, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 2, 1, 0, 4, 4, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 1, 2, 5, 7, 4, 5, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 8, 2, 1, 8, 4, 4, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 1, 2, 0, 7, 4, 0, $planks, $planks, false);

		$this->placeBlock($level, $glassPane, 4, 2, 0, $boundingBox);
		$this->placeBlock($level, $glassPane, 5, 2, 0, $boundingBox);
		$this->placeBlock($level, $glassPane, 6, 2, 0, $boundingBox);
		$this->placeBlock($level, $glassPane, 4, 3, 0, $boundingBox);
		$this->placeBlock($level, $glassPane, 5, 3, 0, $boundingBox);
		$this->placeBlock($level, $glassPane, 6, 3, 0, $boundingBox);
		$this->placeBlock($level, $glassPane, 0, 2, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 0, 2, 3, $boundingBox);
		$this->placeBlock($level, $glassPane, 0, 3, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 0, 3, 3, $boundingBox);
		$this->placeBlock($level, $glassPane, 8, 2, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 8, 2, 3, $boundingBox);
		$this->placeBlock($level, $glassPane, 8, 3, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 8, 3, 3, $boundingBox);
		$this->placeBlock($level, $glassPane, 2, 2, 5, $boundingBox);
		$this->placeBlock($level, $glassPane, 3, 2, 5, $boundingBox);
		$this->placeBlock($level, $glassPane, 5, 2, 5, $boundingBox);
		$this->placeBlock($level, $glassPane, 6, 2, 5, $boundingBox);

		$this->generateBox($level, $boundingBox, 1, 4, 1, 7, 4, 1, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 1, 4, 4, 7, 4, 4, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 1, 3, 4, 7, 3, 4, $bookshelf, $bookshelf, false);

		$this->placeBlock($level, $planks, 7, 1, 4, $boundingBox);
		$this->placeBlock($level, $stairsE, 7, 1, 3, $boundingBox);
		$this->placeBlock($level, $stairsN, 6, 1, 4, $boundingBox);
		$this->placeBlock($level, $stairsN, 5, 1, 4, $boundingBox);
		$this->placeBlock($level, $stairsN, 4, 1, 4, $boundingBox);
		$this->placeBlock($level, $stairsN, 3, 1, 4, $boundingBox);
		$this->placeBlock($level, $fence, 6, 1, 3, $boundingBox);
		$this->placeBlock($level, $brownCarpet, 6, 2, 3, $boundingBox);
		$this->placeBlock($level, $fence, 4, 1, 3, $boundingBox);
		$this->placeBlock($level, $brownCarpet, 4, 2, 3, $boundingBox);
		$this->placeBlock($level, $craftingTable, 7, 1, 1, $boundingBox);

		$this->placeBlock($level, $air, 1, 1, 0, $boundingBox);
		$this->placeBlock($level, $air, 1, 2, 0, $boundingBox);
		$this->placeDoor($level, $boundingBox, $random, 1, 1, 0, 0);

		if ($this->getBlock($level, 1, 0, -1, $boundingBox)->equals($air) &&
			!$this->getBlock($level, 1, -1, -1, $boundingBox)->equals($air)) {
			$this->placeBlock($level, $cobbleStairsN, 1, 0, -1, $boundingBox);
			if ($this->getBlock($level, 1, -1, -1, $boundingBox)->getId() === BlockIds::GRASS_PATH) {
				$this->placeBlock($level, new BlockState(BlockIds::GRASS, 0), 1, -1, -1, $boundingBox);
			}
		}

		for ($x = 0; $x < 9; $x++) {
			for ($z = 0; $z < 6; $z++) {
				$this->fillAirColumnUp($level, $x, 9, $z, $boundingBox);
				$this->fillColumnDown($level, $cobble, $x, -1, $z, $boundingBox);
			}
		}

		return true;
	}
}
