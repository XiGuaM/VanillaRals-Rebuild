<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class VillageSmallTemple extends VillagePiece {

	public function __construct(?VillageStart $start, int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($start, $genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(?VillageStart $start, array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, 0, 0, 0, 5, 12, 9, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($start, $genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "ViST";
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		if ($this->horizPos < 0) {
			$this->horizPos = $this->getAverageGroundHeight($level, $boundingBox);
			if ($this->horizPos < 0) {
				return true;
			}
			$this->boundingBox->move(0, $this->horizPos - $this->boundingBox->y1 + 11, 0);
		}

		$cobble = new BlockState(BlockIds::COBBLESTONE, 0);
		$stairsN = $this->getSpecificBlock(new BlockState(BlockIds::COBBLESTONE_STAIRS, 0));
		$stairsW = $this->getSpecificBlock(new BlockState(BlockIds::COBBLESTONE_STAIRS, 2));
		$stairsE = $this->getSpecificBlock(new BlockState(BlockIds::COBBLESTONE_STAIRS, 3));
		$glassPane = new BlockState(BlockIds::GLASS_PANE, 0);
		$air = BlockState::AIR();
		$ladderW = new BlockState(BlockIds::LADDER, 4);

		$this->generateBox($level, $boundingBox, 1, 1, 1, 3, 3, 7, $air, $air, false);
		$this->generateBox($level, $boundingBox, 1, 5, 1, 3, 9, 3, $air, $air, false);
		$this->generateBox($level, $boundingBox, 1, 0, 0, 3, 0, 8, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 1, 1, 0, 3, 10, 0, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 1, 1, 0, 10, 3, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 4, 1, 1, 4, 10, 3, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 0, 4, 0, 4, 7, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 4, 0, 4, 4, 4, 7, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 1, 1, 8, 3, 4, 8, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 1, 5, 4, 3, 10, 4, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 1, 5, 5, 3, 5, 7, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 9, 0, 4, 9, 4, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 4, 0, 4, 4, 4, $cobble, $cobble, false);

		$this->placeBlock($level, $cobble, 0, 11, 2, $boundingBox);
		$this->placeBlock($level, $cobble, 4, 11, 2, $boundingBox);
		$this->placeBlock($level, $cobble, 2, 11, 0, $boundingBox);
		$this->placeBlock($level, $cobble, 2, 11, 4, $boundingBox);
		$this->placeBlock($level, $cobble, 1, 1, 6, $boundingBox);
		$this->placeBlock($level, $cobble, 1, 1, 7, $boundingBox);
		$this->placeBlock($level, $cobble, 2, 1, 7, $boundingBox);
		$this->placeBlock($level, $cobble, 3, 1, 6, $boundingBox);
		$this->placeBlock($level, $cobble, 3, 1, 7, $boundingBox);
		$this->placeBlock($level, $stairsN, 1, 1, 5, $boundingBox);
		$this->placeBlock($level, $stairsN, 2, 1, 6, $boundingBox);
		$this->placeBlock($level, $stairsN, 3, 1, 5, $boundingBox);
		$this->placeBlock($level, $stairsW, 1, 2, 7, $boundingBox);
		$this->placeBlock($level, $stairsE, 3, 2, 7, $boundingBox);

		$this->placeBlock($level, $glassPane, 0, 2, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 0, 3, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 4, 2, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 4, 3, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 0, 6, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 0, 7, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 4, 6, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 4, 7, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 2, 6, 0, $boundingBox);
		$this->placeBlock($level, $glassPane, 2, 7, 0, $boundingBox);
		$this->placeBlock($level, $glassPane, 2, 6, 4, $boundingBox);
		$this->placeBlock($level, $glassPane, 2, 7, 4, $boundingBox);
		$this->placeBlock($level, $glassPane, 0, 3, 6, $boundingBox);
		$this->placeBlock($level, $glassPane, 4, 3, 6, $boundingBox);
		$this->placeBlock($level, $glassPane, 2, 3, 8, $boundingBox);

		$this->placeTorch($level, 1, 2, 4, 7, $boundingBox);
		$this->placeTorch($level, 3, 1, 4, 6, $boundingBox);
		$this->placeTorch($level, 2, 3, 4, 6, $boundingBox);
		$this->placeTorch($level, 0, 2, 4, 5, $boundingBox);

		for ($y = 1; $y <= 9; $y++) {
			$this->placeBlock($level, $ladderW, 3, $y, 3, $boundingBox);
		}

		$this->placeBlock($level, $air, 2, 1, 0, $boundingBox);
		$this->placeBlock($level, $air, 2, 2, 0, $boundingBox);
		$this->placeDoor($level, $boundingBox, $random, 2, 1, 0, 0);

		if ($this->getBlock($level, 2, 0, -1, $boundingBox)->equals($air) &&
			!$this->getBlock($level, 2, -1, -1, $boundingBox)->equals($air)) {
			$this->placeBlock($level, $stairsN, 2, 0, -1, $boundingBox);
			if ($this->getBlock($level, 2, -1, -1, $boundingBox)->getId() === BlockIds::GRASS_PATH) {
				$this->placeBlock($level, new BlockState(BlockIds::GRASS, 0), 2, -1, -1, $boundingBox);
			}
		}

		for ($x = 0; $x < 5; $x++) {
			for ($z = 0; $z < 9; $z++) {
				$this->fillAirColumnUp($level, $x, 12, $z, $boundingBox);
				$this->fillColumnDown($level, $cobble, $x, -1, $z, $boundingBox);
			}
		}

		return true;
	}
}
