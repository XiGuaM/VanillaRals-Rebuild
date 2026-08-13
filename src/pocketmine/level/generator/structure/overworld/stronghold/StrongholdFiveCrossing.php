<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class StrongholdFiveCrossing extends StrongholdPiece {
	private bool $leftLow;
	private bool $leftHigh;
	private bool $rightLow;
	private bool $rightHigh;

	public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->entryDoor = $this->randomSmallDoor($random);
		$this->boundingBox = $boundingBox;
		$this->leftLow = $random->nextBoolean();
		$this->leftHigh = $random->nextBoolean();
		$this->rightLow = $random->nextBoolean();
		$this->rightHigh = $random->nextBoundedInt(3) > 0;
	}

	public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -4, -3, 0, 10, 9, 11, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "SH5C";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$lowX = 3;
		$highX = 5;

		$orientation = $this->getOrientation();
		if ($orientation === 2 || $orientation === 0) {
			$lowX = 8 - $lowX;
			$highX = 8 - $highX;
		}

		$this->generateSmallDoorChildForward($piece, $pieces, $random, 5, 1);

		if ($this->leftLow) {
			$this->generateSmallDoorChildLeft($piece, $pieces, $random, $lowX, 1);
		}
		if ($this->leftHigh) {
			$this->generateSmallDoorChildLeft($piece, $pieces, $random, $highX, 7);
		}
		if ($this->rightLow) {
			$this->generateSmallDoorChildRight($piece, $pieces, $random, $lowX, 1);
		}
		if ($this->rightHigh) {
			$this->generateSmallDoorChildRight($piece, $pieces, $random, $highX, 7);
		}
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$smoothStoneSelector = new StrongholdSmoothStoneSelector();
		$air = BlockState::AIR();
		$stoneBrickSlab = new BlockState(BlockIds::STONE_SLAB, 5);
		$smoothStoneSlabDouble = new BlockState(BlockIds::DOUBLE_SLAB, 0);
		$torch = new BlockState(BlockIds::TORCH, 4);

		$this->generateBoxWithSelector($level, $boundingBox, 0, 0, 0, 9, 8, 10, true, $random, $smoothStoneSelector);
		$this->generateSmallDoor($level, $boundingBox, $this->entryDoor, 4, 3, 0);

		if ($this->leftLow) {
			$this->generateBox($level, $boundingBox, 0, 3, 1, 0, 5, 3, $air, $air, false);
		}
		if ($this->rightLow) {
			$this->generateBox($level, $boundingBox, 9, 3, 1, 9, 5, 3, $air, $air, false);
		}
		if ($this->leftHigh) {
			$this->generateBox($level, $boundingBox, 0, 5, 7, 0, 7, 9, $air, $air, false);
		}
		if ($this->rightHigh) {
			$this->generateBox($level, $boundingBox, 9, 5, 7, 9, 7, 9, $air, $air, false);
		}

		$this->generateBox($level, $boundingBox, 5, 1, 10, 7, 3, 10, $air, $air, false);

		$this->generateBoxWithSelector($level, $boundingBox, 1, 2, 1, 8, 2, 6, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 4, 1, 5, 4, 4, 9, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 8, 1, 5, 8, 4, 9, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 1, 4, 7, 3, 4, 9, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 1, 3, 5, 3, 3, 6, false, $random, $smoothStoneSelector);
		$this->generateBox($level, $boundingBox, 1, 3, 4, 3, 3, 4, $stoneBrickSlab, $stoneBrickSlab, false);
		$this->generateBox($level, $boundingBox, 1, 4, 6, 3, 4, 6, $stoneBrickSlab, $stoneBrickSlab, false);
		$this->generateBoxWithSelector($level, $boundingBox, 5, 1, 7, 7, 1, 8, false, $random, $smoothStoneSelector);
		$this->generateBox($level, $boundingBox, 5, 1, 9, 7, 1, 9, $stoneBrickSlab, $stoneBrickSlab, false);
		$this->generateBox($level, $boundingBox, 5, 2, 7, 7, 2, 7, $stoneBrickSlab, $stoneBrickSlab, false);
		$this->generateBox($level, $boundingBox, 4, 5, 7, 4, 5, 9, $stoneBrickSlab, $stoneBrickSlab, false);
		$this->generateBox($level, $boundingBox, 8, 5, 7, 8, 5, 9, $stoneBrickSlab, $stoneBrickSlab, false);
		$this->generateBox($level, $boundingBox, 5, 5, 7, 7, 5, 9, $smoothStoneSlabDouble, $smoothStoneSlabDouble, false);

		$this->placeBlock($level, $torch, 6, 5, 6, $boundingBox);

		return true;
	}
}
