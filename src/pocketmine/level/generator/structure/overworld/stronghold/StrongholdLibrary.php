<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class StrongholdLibrary extends StrongholdPiece {
	private bool $isTall;

	public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->entryDoor = $this->randomSmallDoor($random);
		$this->boundingBox = $boundingBox;
		$this->isTall = $boundingBox->getYSpan() > 6;
	}

	public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -4, -1, 0, 14, 11, 15, $orientation);
		if (!self::isOkBox($boundingBox) || StructurePiece::findCollisionPiece($pieces, $boundingBox) !== null) {
			$boundingBox = BoundingBox::orientBox($x, $y, $z, -4, -1, 0, 14, 6, 15, $orientation);
			if (!self::isOkBox($boundingBox) || StructurePiece::findCollisionPiece($pieces, $boundingBox) !== null) {
				return null;
			}
		}
		return new self($genDepth, $random, $boundingBox, $orientation);
	}

	public function getType() : string {
		return "SHLi";
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$height = $this->isTall ? 11 : 6;
		$smoothStoneSelector = new StrongholdSmoothStoneSelector();
		$cobweb = new BlockState(BlockIds::COBWEB, 0);
		$oakPlanks = new BlockState(BlockIds::PLANKS, 0);
		$bookshelf = new BlockState(BlockIds::BOOKSHELF, 0);
		$oakFence = new BlockState(BlockIds::FENCE, 0);
		$torchE = new BlockState(BlockIds::TORCH, 1);
		$torchW = new BlockState(BlockIds::TORCH, 2);
		$ladderS = new BlockState(BlockIds::LADDER, 3);
		$air = BlockState::AIR();

		$this->generateBoxWithSelector($level, $boundingBox, 0, 0, 0, 13, $height - 1, 14, true, $random, $smoothStoneSelector);
		$this->generateSmallDoor($level, $boundingBox, $this->entryDoor, 4, 1, 0);
		$this->generateMaybeBox($level, $boundingBox, $random, 7, 2, 1, 1, 11, 4, 13, $cobweb, $cobweb, false, false);

		for ($z = 1; $z <= 13; $z++) {
			if (($z - 1) % 4 == 0) {
				$this->generateBox($level, $boundingBox, 1, 1, $z, 1, 4, $z, $oakPlanks, $oakPlanks, false);
				$this->generateBox($level, $boundingBox, 12, 1, $z, 12, 4, $z, $oakPlanks, $oakPlanks, false);
				$this->placeBlock($level, $torchE, 2, 3, $z, $boundingBox);
				$this->placeBlock($level, $torchW, 11, 3, $z, $boundingBox);
				if ($this->isTall) {
					$this->generateBox($level, $boundingBox, 1, 6, $z, 1, 9, $z, $oakPlanks, $oakPlanks, false);
					$this->generateBox($level, $boundingBox, 12, 6, $z, 12, 9, $z, $oakPlanks, $oakPlanks, false);
				}
			} else {
				$this->generateBox($level, $boundingBox, 1, 1, $z, 1, 4, $z, $bookshelf, $bookshelf, false);
				$this->generateBox($level, $boundingBox, 12, 1, $z, 12, 4, $z, $bookshelf, $bookshelf, false);
				if ($this->isTall) {
					$this->generateBox($level, $boundingBox, 1, 6, $z, 1, 9, $z, $bookshelf, $bookshelf, false);
					$this->generateBox($level, $boundingBox, 12, 6, $z, 12, 9, $z, $bookshelf, $bookshelf, false);
				}
			}
		}

		for ($z = 3; $z < 12; $z += 2) {
			$this->generateBox($level, $boundingBox, 3, 1, $z, 4, 3, $z, $bookshelf, $bookshelf, false);
			$this->generateBox($level, $boundingBox, 6, 1, $z, 7, 3, $z, $bookshelf, $bookshelf, false);
			$this->generateBox($level, $boundingBox, 9, 1, $z, 10, 3, $z, $bookshelf, $bookshelf, false);
		}

		if ($this->isTall) {
			$this->generateBox($level, $boundingBox, 1, 5, 1, 3, 5, 13, $oakPlanks, $oakPlanks, false);
			$this->generateBox($level, $boundingBox, 10, 5, 1, 12, 5, 13, $oakPlanks, $oakPlanks, false);
			$this->generateBox($level, $boundingBox, 4, 5, 1, 9, 5, 2, $oakPlanks, $oakPlanks, false);
			$this->generateBox($level, $boundingBox, 4, 5, 12, 9, 5, 13, $oakPlanks, $oakPlanks, false);
			$this->placeBlock($level, $oakPlanks, 9, 5, 11, $boundingBox);
			$this->placeBlock($level, $oakPlanks, 8, 5, 11, $boundingBox);
			$this->placeBlock($level, $oakPlanks, 9, 5, 10, $boundingBox);
			$this->generateBox($level, $boundingBox, 3, 6, 3, 3, 6, 11, $oakFence, $oakFence, false);
			$this->generateBox($level, $boundingBox, 10, 6, 3, 10, 6, 9, $oakFence, $oakFence, false);
			$this->generateBox($level, $boundingBox, 4, 6, 2, 9, 6, 2, $oakFence, $oakFence, false);
			$this->generateBox($level, $boundingBox, 4, 6, 12, 7, 6, 12, $oakFence, $oakFence, false);
			$this->placeBlock($level, $oakFence, 3, 6, 2, $boundingBox);
			$this->placeBlock($level, $oakFence, 3, 6, 12, $boundingBox);
			$this->placeBlock($level, $oakFence, 10, 6, 2, $boundingBox);

			for ($i = 0; $i <= 2; $i++) {
				$this->placeBlock($level, $oakFence, 8 + $i, 6, 12 - $i, $boundingBox);
				if ($i != 2) {
					$this->placeBlock($level, $oakFence, 8 + $i, 6, 11 - $i, $boundingBox);
				}
			}

			$this->placeBlock($level, $ladderS, 10, 1, 13, $boundingBox);
			$this->placeBlock($level, $ladderS, 10, 2, 13, $boundingBox);
			$this->placeBlock($level, $ladderS, 10, 3, 13, $boundingBox);
			$this->placeBlock($level, $ladderS, 10, 4, 13, $boundingBox);
			$this->placeBlock($level, $ladderS, 10, 5, 13, $boundingBox);
			$this->placeBlock($level, $ladderS, 10, 6, 13, $boundingBox);
			$this->placeBlock($level, $ladderS, 10, 7, 13, $boundingBox);

			$this->placeBlock($level, $oakFence, 6, 9, 7, $boundingBox);
			$this->placeBlock($level, $oakFence, 7, 9, 7, $boundingBox);
			$this->placeBlock($level, $oakFence, 6, 8, 7, $boundingBox);
			$this->placeBlock($level, $oakFence, 7, 8, 7, $boundingBox);
			$this->placeBlock($level, $oakFence, 6, 7, 7, $boundingBox);
			$this->placeBlock($level, $oakFence, 7, 7, 7, $boundingBox);
			$this->placeBlock($level, $oakFence, 5, 7, 7, $boundingBox);
			$this->placeBlock($level, $oakFence, 8, 7, 7, $boundingBox);
			$this->placeBlock($level, $oakFence, 6, 7, 6, $boundingBox);
			$this->placeBlock($level, $oakFence, 6, 7, 8, $boundingBox);
			$this->placeBlock($level, $oakFence, 7, 7, 6, $boundingBox);
			$this->placeBlock($level, $oakFence, 7, 7, 8, $boundingBox);

			$this->placeBlock($level, new BlockState(BlockIds::TORCH, 5), 5, 8, 7, $boundingBox);
			$this->placeBlock($level, new BlockState(BlockIds::TORCH, 5), 8, 8, 7, $boundingBox);
			$this->placeBlock($level, new BlockState(BlockIds::TORCH, 5), 6, 8, 6, $boundingBox);
			$this->placeBlock($level, new BlockState(BlockIds::TORCH, 5), 6, 8, 8, $boundingBox);
			$this->placeBlock($level, new BlockState(BlockIds::TORCH, 5), 7, 8, 6, $boundingBox);
			$this->placeBlock($level, new BlockState(BlockIds::TORCH, 5), 7, 8, 8, $boundingBox);
		}

		$orientation = $this->getOrientation();
		$chestMeta = $orientation === null ? 2 : $orientation;
		$this->placeBlock($level, new BlockState(BlockIds::CHEST, $chestMeta), 3, 3, 5, $boundingBox);

		if ($this->isTall) {
			$this->placeBlock($level, $air, 12, 9, 1, $boundingBox);
			$this->placeBlock($level, new BlockState(BlockIds::CHEST, $chestMeta), 12, 8, 1, $boundingBox);
		}

		return true;
	}
}
