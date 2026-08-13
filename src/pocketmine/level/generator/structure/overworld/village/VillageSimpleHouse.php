<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class VillageSimpleHouse extends VillagePiece {
	private bool $hasTerrace;

	public function __construct(?VillageStart $start, int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($start, $genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
		$this->hasTerrace = $random->nextBoolean();
	}

	public static function createPiece(?VillageStart $start, array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, 0, 0, 0, 5, 6, 5, $orientation);
		return StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($start, $genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "ViSH";
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		if ($this->horizPos < 0) {
			$this->horizPos = $this->getAverageGroundHeight($level, $boundingBox);
			if ($this->horizPos < 0) {
				return true;
			}
			$this->boundingBox->move(0, $this->horizPos - $this->boundingBox->y1 + 5, 0);
		}

		$cobble = $this->getSpecificBlock(new BlockState(BlockIds::COBBLESTONE, 0));
		$planks = $this->getSpecificBlock(new BlockState(BlockIds::PLANKS, 0));
		$stairsN = $this->getSpecificBlock(new BlockState(BlockIds::COBBLESTONE_STAIRS, 0));
		$log = $this->getSpecificBlock(new BlockState(BlockIds::LOG, 0));
		$fence = $this->getSpecificBlock(new BlockState(BlockIds::FENCE, 0));
		$glassPane = new BlockState(BlockIds::GLASS_PANE, 0);
		$air = BlockState::AIR();
		$ladderS = new BlockState(BlockIds::LADDER, 3);

		$this->generateBox($level, $boundingBox, 0, 0, 0, 4, 0, 4, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 4, 0, 4, 4, 4, $log, $log, false);
		$this->generateBox($level, $boundingBox, 1, 4, 1, 3, 4, 3, $planks, $planks, false);

		$this->placeBlock($level, $cobble, 0, 1, 0, $boundingBox);
		$this->placeBlock($level, $cobble, 0, 2, 0, $boundingBox);
		$this->placeBlock($level, $cobble, 0, 3, 0, $boundingBox);
		$this->placeBlock($level, $cobble, 4, 1, 0, $boundingBox);
		$this->placeBlock($level, $cobble, 4, 2, 0, $boundingBox);
		$this->placeBlock($level, $cobble, 4, 3, 0, $boundingBox);
		$this->placeBlock($level, $cobble, 0, 1, 4, $boundingBox);
		$this->placeBlock($level, $cobble, 0, 2, 4, $boundingBox);
		$this->placeBlock($level, $cobble, 0, 3, 4, $boundingBox);
		$this->placeBlock($level, $cobble, 4, 1, 4, $boundingBox);
		$this->placeBlock($level, $cobble, 4, 2, 4, $boundingBox);
		$this->placeBlock($level, $cobble, 4, 3, 4, $boundingBox);

		$this->generateBox($level, $boundingBox, 0, 1, 1, 0, 3, 3, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 4, 1, 1, 4, 3, 3, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 1, 1, 4, 3, 3, 4, $planks, $planks, false);

		$this->placeBlock($level, $glassPane, 0, 2, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 2, 2, 4, $boundingBox);
		$this->placeBlock($level, $glassPane, 4, 2, 2, $boundingBox);

		$this->placeBlock($level, $planks, 1, 1, 0, $boundingBox);
		$this->placeBlock($level, $planks, 1, 2, 0, $boundingBox);
		$this->placeBlock($level, $planks, 1, 3, 0, $boundingBox);
		$this->placeBlock($level, $planks, 2, 3, 0, $boundingBox);
		$this->placeBlock($level, $planks, 3, 3, 0, $boundingBox);
		$this->placeBlock($level, $planks, 3, 2, 0, $boundingBox);
		$this->placeBlock($level, $planks, 3, 1, 0, $boundingBox);

		if ($this->getBlock($level, 2, 0, -1, $boundingBox)->equals($air) &&
			!$this->getBlock($level, 2, -1, -1, $boundingBox)->equals($air)) {
			$this->placeBlock($level, $stairsN, 2, 0, -1, $boundingBox);
			if ($this->getBlock($level, 2, -1, -1, $boundingBox)->getId() === BlockIds::GRASS_PATH) {
				$this->placeBlock($level, new BlockState(BlockIds::GRASS, 0), 2, -1, -1, $boundingBox);
			}
		}

		$this->generateBox($level, $boundingBox, 1, 1, 1, 3, 3, 3, $air, $air, false);

		if ($this->hasTerrace) {
			$this->placeBlock($level, $fence, 0, 5, 0, $boundingBox);
			$this->placeBlock($level, $fence, 1, 5, 0, $boundingBox);
			$this->placeBlock($level, $fence, 2, 5, 0, $boundingBox);
			$this->placeBlock($level, $fence, 3, 5, 0, $boundingBox);
			$this->placeBlock($level, $fence, 4, 5, 0, $boundingBox);
			$this->placeBlock($level, $fence, 0, 5, 4, $boundingBox);
			$this->placeBlock($level, $fence, 1, 5, 4, $boundingBox);
			$this->placeBlock($level, $fence, 2, 5, 4, $boundingBox);
			$this->placeBlock($level, $fence, 3, 5, 4, $boundingBox);
			$this->placeBlock($level, $fence, 4, 5, 4, $boundingBox);
			$this->placeBlock($level, $fence, 4, 5, 1, $boundingBox);
			$this->placeBlock($level, $fence, 4, 5, 2, $boundingBox);
			$this->placeBlock($level, $fence, 4, 5, 3, $boundingBox);
			$this->placeBlock($level, $fence, 0, 5, 1, $boundingBox);
			$this->placeBlock($level, $fence, 0, 5, 2, $boundingBox);
			$this->placeBlock($level, $fence, 0, 5, 3, $boundingBox);

			$this->placeBlock($level, $ladderS, 3, 1, 3, $boundingBox);
			$this->placeBlock($level, $ladderS, 3, 2, 3, $boundingBox);
			$this->placeBlock($level, $ladderS, 3, 3, 3, $boundingBox);
			$this->placeBlock($level, $ladderS, 3, 4, 3, $boundingBox);
		}

		$this->placeTorch($level, 0, 2, 3, 1, $boundingBox);

		for ($x = 0; $x < 5; $x++) {
			for ($z = 0; $z < 5; $z++) {
				$this->fillAirColumnUp($level, $x, 6, $z, $boundingBox);
				$this->fillColumnDown($level, $cobble, $x, -1, $z, $boundingBox);
			}
		}

		return true;
	}
}
