<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

class VillageSmithy extends VillagePiece {
	private bool $hasPlacedChest = false;

	public function __construct(?VillageStart $start, int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($start, $genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(?VillageStart $start, array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, 0, 0, 0, 10, 6, 7, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($start, $genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "ViS";
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		if ($this->horizPos < 0) {
			$this->horizPos = $this->getAverageGroundHeight($level, $boundingBox);
			if ($this->horizPos < 0) {
				return true;
			}
			$this->boundingBox->move(0, $this->horizPos - $this->boundingBox->y1 + 5, 0);
		}

		$cobble = new BlockState(BlockIds::COBBLESTONE, 0);
		$stairsN = $this->getSpecificBlock(new BlockState(BlockIds::WOOD_STAIRS, 0));
		$stairsW = $this->getSpecificBlock(new BlockState(BlockIds::WOOD_STAIRS, 2));
		$planks = $this->getSpecificBlock(new BlockState(BlockIds::PLANKS, 0));
		$cobbleStairsN = $this->getSpecificBlock(new BlockState(BlockIds::COBBLESTONE_STAIRS, 0));
		$log = $this->getSpecificBlock(new BlockState(BlockIds::LOG, 0));
		$fence = $this->getSpecificBlock(new BlockState(BlockIds::FENCE, 0));
		$glassPane = new BlockState(BlockIds::GLASS_PANE, 0);
		$ironBars = new BlockState(BlockIds::IRON_BARS, 0);
		$stoneSlab = new BlockState(BlockIds::STONE_SLAB, 0);
		$doubleStoneSlab = new BlockState(BlockIds::DOUBLE_SLAB, 0);
		$air = BlockState::AIR();
		$lava = new BlockState(BlockIds::LAVA, 0);
		$furnace = new BlockState(BlockIds::FURNACE, 3);

		$this->generateBox($level, $boundingBox, 0, 1, 0, 9, 4, 6, $air, $air, false);
		$this->generateBox($level, $boundingBox, 0, 0, 0, 9, 0, 6, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 4, 0, 9, 4, 6, $cobble, $cobble, false);
		$this->generateBox($level, $boundingBox, 0, 5, 0, 9, 5, 6, $stoneSlab, $stoneSlab, false);
		$this->generateBox($level, $boundingBox, 1, 5, 1, 8, 5, 5, $air, $air, false);
		$this->generateBox($level, $boundingBox, 1, 1, 0, 2, 3, 0, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 0, 1, 0, 0, 4, 0, $log, $log, false);
		$this->generateBox($level, $boundingBox, 3, 1, 0, 3, 4, 0, $log, $log, false);
		$this->generateBox($level, $boundingBox, 0, 1, 6, 0, 4, 6, $log, $log, false);
		$this->placeBlock($level, $planks, 3, 3, 1, $boundingBox);
		$this->generateBox($level, $boundingBox, 3, 1, 2, 3, 3, 2, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 4, 1, 3, 5, 3, 3, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 0, 1, 1, 0, 3, 5, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 1, 1, 6, 5, 3, 6, $planks, $planks, false);
		$this->generateBox($level, $boundingBox, 5, 1, 0, 5, 3, 0, $fence, $fence, false);
		$this->generateBox($level, $boundingBox, 9, 1, 0, 9, 3, 0, $fence, $fence, false);
		$this->generateBox($level, $boundingBox, 6, 1, 4, 9, 4, 6, $cobble, $cobble, false);

		$this->placeBlock($level, $lava, 7, 1, 5, $boundingBox);
		$this->placeBlock($level, $lava, 8, 1, 5, $boundingBox);
		$this->placeBlock($level, $ironBars, 9, 2, 5, $boundingBox);
		$this->placeBlock($level, $ironBars, 9, 2, 4, $boundingBox);
		$this->generateBox($level, $boundingBox, 7, 2, 4, 8, 2, 5, $air, $air, false);
		$this->placeBlock($level, $cobble, 6, 1, 3, $boundingBox);

		$this->placeBlock($level, $furnace, 6, 2, 3, $boundingBox);
		$this->placeBlock($level, $furnace, 6, 3, 3, $boundingBox);

		$this->placeBlock($level, $doubleStoneSlab, 8, 1, 1, $boundingBox);
		$this->placeBlock($level, $glassPane, 0, 2, 2, $boundingBox);
		$this->placeBlock($level, $glassPane, 0, 2, 4, $boundingBox);
		$this->placeBlock($level, $glassPane, 2, 2, 6, $boundingBox);
		$this->placeBlock($level, $glassPane, 4, 2, 6, $boundingBox);
		$this->placeBlock($level, $fence, 2, 1, 4, $boundingBox);
		$this->placeBlock($level, new BlockState(BlockIds::CARPET, 12), 2, 2, 4, $boundingBox);
		$this->placeBlock($level, $planks, 1, 1, 5, $boundingBox);
		$this->placeBlock($level, $stairsN, 2, 1, 5, $boundingBox);
		$this->placeBlock($level, $stairsW, 1, 1, 4, $boundingBox);

		if (!$this->hasPlacedChest && $boundingBox->isInside(new Vector3($this->getWorldX(5, 5), $this->getWorldY(1), $this->getWorldZ(5, 5)))) {
			$this->hasPlacedChest = true;
			$orientation = $this->getOrientation();
			$chestMeta = $orientation === null ? 2 : $orientation;
			$this->placeBlock($level, new BlockState(BlockIds::CHEST, $chestMeta), 5, 1, 5, $boundingBox);
		}

		for ($x = 6; $x <= 8; $x++) {
			if ($this->getBlock($level, $x, 0, -1, $boundingBox)->equals($air) &&
				!$this->getBlock($level, $x, -1, -1, $boundingBox)->equals($air)) {
				$this->placeBlock($level, $cobbleStairsN, $x, 0, -1, $boundingBox);
				if ($this->getBlock($level, $x, -1, -1, $boundingBox)->getId() === BlockIds::GRASS_PATH) {
					$this->placeBlock($level, new BlockState(BlockIds::GRASS, 0), $x, -1, -1, $boundingBox);
				}
			}
		}

		for ($x = 0; $x < 10; $x++) {
			for ($z = 0; $z < 7; $z++) {
				$this->fillAirColumnUp($level, $x, 6, $z, $boundingBox);
				$this->fillColumnDown($level, $cobble, $x, -1, $z, $boundingBox);
			}
		}

		return true;
	}
}
