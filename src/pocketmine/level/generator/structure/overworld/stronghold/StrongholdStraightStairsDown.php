<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class StrongholdStraightStairsDown extends StrongholdPiece {

	public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->entryDoor = $this->randomSmallDoor($random);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -7, 0, 5, 11, 8, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "SHSSD";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$this->generateSmallDoorChildForward($piece, $pieces, $random, 1, 1);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$smoothStoneSelector = new StrongholdSmoothStoneSelector();
		$stairsS = new BlockState(BlockIds::COBBLESTONE_STAIRS, 1);
		$stoneBricks = new BlockState(BlockIds::STONE_BRICKS, 0);

		$this->generateBoxWithSelector($level, $boundingBox, 0, 0, 0, 4, 10, 7, true, $random, $smoothStoneSelector);
		$this->generateSmallDoor($level, $boundingBox, $this->entryDoor, 1, 7, 0);
		$this->generateSmallDoor($level, $boundingBox, StrongholdPiece::DOOR_OPENING, 1, 1, 7);

		for ($i = 0; $i < 6; $i++) {
			$this->placeBlock($level, $stairsS, 1, 6 - $i, 1 + $i, $boundingBox);
			$this->placeBlock($level, $stairsS, 2, 6 - $i, 1 + $i, $boundingBox);
			$this->placeBlock($level, $stairsS, 3, 6 - $i, 1 + $i, $boundingBox);

			if ($i < 5) {
				$this->placeBlock($level, $stoneBricks, 1, 5 - $i, 1 + $i, $boundingBox);
				$this->placeBlock($level, $stoneBricks, 2, 5 - $i, 1 + $i, $boundingBox);
				$this->placeBlock($level, $stoneBricks, 3, 5 - $i, 1 + $i, $boundingBox);
			}
		}

		return true;
	}
}
