<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class StrongholdStraight extends StrongholdPiece {
	private bool $leftChild;
	private bool $rightChild;

	public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->entryDoor = $this->randomSmallDoor($random);
		$this->boundingBox = $boundingBox;
		$this->leftChild = $random->nextBoundedInt(2) === 0;
		$this->rightChild = $random->nextBoundedInt(2) === 0;
	}

	public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -1, 0, 5, 5, 7, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "SHS";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$this->generateSmallDoorChildForward($piece, $pieces, $random, 1, 1);

		if ($this->leftChild) {
			$this->generateSmallDoorChildLeft($piece, $pieces, $random, 1, 2);
		}
		if ($this->rightChild) {
			$this->generateSmallDoorChildRight($piece, $pieces, $random, 1, 2);
		}
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$smoothStoneSelector = new StrongholdSmoothStoneSelector();
		$stoneBricks = new BlockState(BlockIds::STONE_BRICKS, 0);
		$air = BlockState::AIR();
		$torchE = new BlockState(BlockIds::TORCH, 1);
		$torchW = new BlockState(BlockIds::TORCH, 2);

		$this->generateBoxWithSelector($level, $boundingBox, 0, 0, 0, 4, 4, 6, true, $random, $smoothStoneSelector);
		$this->generateSmallDoor($level, $boundingBox, $this->entryDoor, 1, 1, 0);
		$this->generateSmallDoor($level, $boundingBox, StrongholdPiece::DOOR_OPENING, 1, 1, 6);

		$this->maybeGenerateBlock($level, $boundingBox, $random, 10, 1, 2, 1, $torchE);
		$this->maybeGenerateBlock($level, $boundingBox, $random, 10, 3, 2, 1, $torchW);
		$this->maybeGenerateBlock($level, $boundingBox, $random, 10, 1, 2, 5, $torchE);
		$this->maybeGenerateBlock($level, $boundingBox, $random, 10, 3, 2, 5, $torchW);

		if ($this->leftChild) {
			$this->generateBox($level, $boundingBox, 0, 1, 2, 0, 3, 4, $air, $air, false);
		}
		if ($this->rightChild) {
			$this->generateBox($level, $boundingBox, 4, 1, 2, 4, 3, 4, $air, $air, false);
		}

		return true;
	}
}
