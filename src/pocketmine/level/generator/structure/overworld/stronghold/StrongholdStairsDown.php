<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;
use function is_int;

class StrongholdStairsDown extends StrongholdPiece {
	private bool $isSource;

	public function __construct(int $genDepth, Random $random, $param3, int $param4) {
		parent::__construct($genDepth);
		$this->isSource = false;
		$this->entryDoor = $this->randomSmallDoor($random);
		if ($param3 instanceof BoundingBox) {
			$this->boundingBox = $param3;
			$this->setOrientation($param4);
		} elseif (is_int($param3)) {
			$this->boundingBox = new BoundingBox($param3, 64, $param4, $param3 + 4, 74, $param4 + 4);
			$this->setOrientation($random->nextBoundedInt(4));
		}
	}

	public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -7, 0, 5, 11, 5, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "SHSD";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		if ($this->isSource) {
			StrongholdPiecesHelper::$imposedPiece = StrongholdFiveCrossing::class;
		}
		$this->generateSmallDoorChildForward($piece, $pieces, $random, 1, 1);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$smoothStoneSelector = new StrongholdSmoothStoneSelector();
		$stoneBricks = new BlockState(BlockIds::STONE_BRICKS, 0);
		$stoneBrickSlab = new BlockState(BlockIds::STONE_SLAB, 5);

		$this->generateBoxWithSelector($level, $boundingBox, 0, 0, 0, 4, 10, 4, true, $random, $smoothStoneSelector);
		$this->generateSmallDoor($level, $boundingBox, $this->entryDoor, 1, 7, 0);
		$this->generateSmallDoor($level, $boundingBox, StrongholdPiece::DOOR_OPENING, 1, 1, 4);

		$this->placeBlock($level, $stoneBricks, 2, 6, 1, $boundingBox);
		$this->placeBlock($level, $stoneBricks, 1, 5, 1, $boundingBox);
		$this->placeBlock($level, $stoneBrickSlab, 1, 6, 1, $boundingBox);
		$this->placeBlock($level, $stoneBricks, 1, 5, 2, $boundingBox);
		$this->placeBlock($level, $stoneBricks, 1, 4, 3, $boundingBox);
		$this->placeBlock($level, $stoneBrickSlab, 1, 5, 3, $boundingBox);
		$this->placeBlock($level, $stoneBricks, 2, 4, 3, $boundingBox);
		$this->placeBlock($level, $stoneBricks, 3, 3, 3, $boundingBox);
		$this->placeBlock($level, $stoneBrickSlab, 3, 4, 3, $boundingBox);
		$this->placeBlock($level, $stoneBricks, 3, 3, 2, $boundingBox);
		$this->placeBlock($level, $stoneBricks, 3, 2, 1, $boundingBox);
		$this->placeBlock($level, $stoneBrickSlab, 3, 3, 1, $boundingBox);
		$this->placeBlock($level, $stoneBricks, 2, 2, 1, $boundingBox);
		$this->placeBlock($level, $stoneBricks, 1, 1, 1, $boundingBox);
		$this->placeBlock($level, $stoneBrickSlab, 1, 2, 1, $boundingBox);
		$this->placeBlock($level, $stoneBricks, 1, 1, 2, $boundingBox);
		$this->placeBlock($level, $stoneBrickSlab, 1, 1, 3, $boundingBox);

		return true;
	}
}
