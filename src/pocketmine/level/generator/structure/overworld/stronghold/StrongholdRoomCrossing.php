<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class StrongholdRoomCrossing extends StrongholdPiece {
	protected int $type;

	public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->entryDoor = $this->randomSmallDoor($random);
		$this->boundingBox = $boundingBox;
		$this->type = $random->nextBoundedInt(5);
	}

	public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -4, -1, 0, 11, 7, 11, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "SHRC";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$this->generateSmallDoorChildForward($piece, $pieces, $random, 4, 1);
		$this->generateSmallDoorChildLeft($piece, $pieces, $random, 1, 4);
		$this->generateSmallDoorChildRight($piece, $pieces, $random, 1, 4);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$smoothStoneSelector = new StrongholdSmoothStoneSelector();
		$stoneBricks = new BlockState(BlockIds::STONE_BRICKS, 0);
		$air = BlockState::AIR();
		$water = new BlockState(BlockIds::STILL_WATER, 0);
		$torch = new BlockState(BlockIds::TORCH, 5);
		$cobblestone = new BlockState(BlockIds::COBBLESTONE, 0);
		$oakPlanks = new BlockState(BlockIds::PLANKS, 0);
		$stoneSlab = new BlockState(BlockIds::STONE_SLAB, 0);

		$this->generateBoxWithSelector($level, $boundingBox, 0, 0, 0, 10, 6, 10, true, $random, $smoothStoneSelector);
		$this->generateSmallDoor($level, $boundingBox, $this->entryDoor, 4, 1, 0);
		$this->generateBox($level, $boundingBox, 4, 1, 10, 6, 3, 10, $air, $air, false);
		$this->generateBox($level, $boundingBox, 0, 1, 4, 0, 3, 6, $air, $air, false);
		$this->generateBox($level, $boundingBox, 10, 1, 4, 10, 3, 6, $air, $air, false);

		switch ($this->type) {
			case 0:
				$this->placeBlock($level, $stoneBricks, 5, 1, 5, $boundingBox);
				$this->placeBlock($level, $stoneBricks, 5, 2, 5, $boundingBox);
				$this->placeBlock($level, $stoneBricks, 5, 3, 5, $boundingBox);
				$this->placeBlock($level, new BlockState(BlockIds::TORCH, 2), 4, 3, 5, $boundingBox);
				$this->placeBlock($level, new BlockState(BlockIds::TORCH, 1), 6, 3, 5, $boundingBox);
				$this->placeBlock($level, new BlockState(BlockIds::TORCH, 4), 5, 3, 4, $boundingBox);
				$this->placeBlock($level, new BlockState(BlockIds::TORCH, 3), 5, 3, 6, $boundingBox);
				$this->placeBlock($level, $stoneSlab, 4, 1, 4, $boundingBox);
				$this->placeBlock($level, $stoneSlab, 4, 1, 5, $boundingBox);
				$this->placeBlock($level, $stoneSlab, 4, 1, 6, $boundingBox);
				$this->placeBlock($level, $stoneSlab, 6, 1, 4, $boundingBox);
				$this->placeBlock($level, $stoneSlab, 6, 1, 5, $boundingBox);
				$this->placeBlock($level, $stoneSlab, 6, 1, 6, $boundingBox);
				$this->placeBlock($level, $stoneSlab, 5, 1, 4, $boundingBox);
				$this->placeBlock($level, $stoneSlab, 5, 1, 6, $boundingBox);
				break;
			case 1:
				for ($i = 0; $i < 5; $i++) {
					$this->placeBlock($level, $stoneBricks, 3, 1, 3 + $i, $boundingBox);
					$this->placeBlock($level, $stoneBricks, 7, 1, 3 + $i, $boundingBox);
					$this->placeBlock($level, $stoneBricks, 3 + $i, 1, 3, $boundingBox);
					$this->placeBlock($level, $stoneBricks, 3 + $i, 1, 7, $boundingBox);
				}
				$this->placeBlock($level, $stoneBricks, 5, 1, 5, $boundingBox);
				$this->placeBlock($level, $stoneBricks, 5, 2, 5, $boundingBox);
				$this->placeBlock($level, $stoneBricks, 5, 3, 5, $boundingBox);
				$this->placeBlock($level, $water, 5, 4, 5, $boundingBox);
				$water1 = new BlockState(BlockIds::STILL_WATER, 1);
				$this->placeBlock($level, $water1, 6, 4, 5, $boundingBox);
				$this->placeBlock($level, $water1, 4, 4, 5, $boundingBox);
				$this->placeBlock($level, $water1, 5, 4, 6, $boundingBox);
				$this->placeBlock($level, $water1, 5, 4, 4, $boundingBox);
				$this->placeBlock($level, $water1, 6, 1, 4, $boundingBox);
				$this->placeBlock($level, $water1, 6, 1, 6, $boundingBox);
				$this->placeBlock($level, $water1, 4, 1, 4, $boundingBox);
				$this->placeBlock($level, $water1, 4, 1, 6, $boundingBox);
				$water9 = new BlockState(BlockIds::STILL_WATER, 9);
				for ($y = 1; $y < 4; $y++) {
					$this->placeBlock($level, $water9, 6, $y, 5, $boundingBox);
					$this->placeBlock($level, $water9, 4, $y, 5, $boundingBox);
					$this->placeBlock($level, $water9, 5, $y, 6, $boundingBox);
					$this->placeBlock($level, $water9, 5, $y, 4, $boundingBox);
				}
				break;
			case 2:
				for ($z = 1; $z <= 9; $z++) {
					$this->placeBlock($level, $cobblestone, 1, 3, $z, $boundingBox);
					$this->placeBlock($level, $cobblestone, 9, 3, $z, $boundingBox);
				}
				for ($x = 1; $x <= 9; $x++) {
					$this->placeBlock($level, $cobblestone, $x, 3, 1, $boundingBox);
					$this->placeBlock($level, $cobblestone, $x, 3, 9, $boundingBox);
				}
				$this->placeBlock($level, $cobblestone, 5, 1, 4, $boundingBox);
				$this->placeBlock($level, $cobblestone, 5, 1, 6, $boundingBox);
				$this->placeBlock($level, $cobblestone, 5, 3, 4, $boundingBox);
				$this->placeBlock($level, $cobblestone, 5, 3, 6, $boundingBox);
				$this->placeBlock($level, $cobblestone, 4, 1, 5, $boundingBox);
				$this->placeBlock($level, $cobblestone, 6, 1, 5, $boundingBox);
				$this->placeBlock($level, $cobblestone, 4, 3, 5, $boundingBox);
				$this->placeBlock($level, $cobblestone, 6, 3, 5, $boundingBox);
				for ($y = 1; $y <= 3; $y++) {
					$this->placeBlock($level, $cobblestone, 4, $y, 4, $boundingBox);
					$this->placeBlock($level, $cobblestone, 6, $y, 4, $boundingBox);
					$this->placeBlock($level, $cobblestone, 4, $y, 6, $boundingBox);
					$this->placeBlock($level, $cobblestone, 6, $y, 6, $boundingBox);
				}
				$this->placeBlock($level, $torch, 5, 3, 5, $boundingBox);
				for ($z = 2; $z <= 8; $z++) {
					$this->placeBlock($level, $oakPlanks, 2, 3, $z, $boundingBox);
					$this->placeBlock($level, $oakPlanks, 3, 3, $z, $boundingBox);
					if ($z <= 3 || $z >= 7) {
						$this->placeBlock($level, $oakPlanks, 4, 3, $z, $boundingBox);
						$this->placeBlock($level, $oakPlanks, 5, 3, $z, $boundingBox);
						$this->placeBlock($level, $oakPlanks, 6, 3, $z, $boundingBox);
					}
					$this->placeBlock($level, $oakPlanks, 7, 3, $z, $boundingBox);
					$this->placeBlock($level, $oakPlanks, 8, 3, $z, $boundingBox);
				}
				$ladderW = new BlockState(BlockIds::LADDER, 4);
				$this->placeBlock($level, $ladderW, 9, 1, 3, $boundingBox);
				$this->placeBlock($level, $ladderW, 9, 2, 3, $boundingBox);
				$this->placeBlock($level, $ladderW, 9, 3, 3, $boundingBox);

				$orientation = $this->getOrientation();
				$chestMeta = $orientation === null ? 2 : $orientation;
				$this->placeBlock($level, new BlockState(BlockIds::CHEST, $chestMeta), 3, 4, 8, $boundingBox);
				break;
		}

		return true;
	}
}
