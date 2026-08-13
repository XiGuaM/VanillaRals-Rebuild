<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

class StrongholdChestCorridor extends StrongholdPiece {
	private bool $hasPlacedChest = false;

	public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->entryDoor = $this->randomSmallDoor($random);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -1, 0, 5, 5, 7, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "SHCC";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$this->generateSmallDoorChildForward($piece, $pieces, $random, 1, 1);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$smoothStoneSelector = new StrongholdSmoothStoneSelector();
		$stoneBricks = new BlockState(BlockIds::STONE_BRICKS, 0);
		$stoneBrickSlab = new BlockState(BlockIds::STONE_SLAB, 5);
		$air = BlockState::AIR();

		$this->generateBoxWithSelector($level, $boundingBox, 0, 0, 0, 4, 4, 6, true, $random, $smoothStoneSelector);
		$this->generateSmallDoor($level, $boundingBox, $this->entryDoor, 1, 1, 0);
		$this->generateSmallDoor($level, $boundingBox, StrongholdPiece::DOOR_OPENING, 1, 1, 6);
		$this->generateBox($level, $boundingBox, 3, 1, 2, 3, 1, 4, $stoneBricks, $stoneBricks, false);

		$this->placeBlock($level, $stoneBrickSlab, 3, 1, 1, $boundingBox);
		$this->placeBlock($level, $stoneBrickSlab, 3, 1, 5, $boundingBox);
		$this->placeBlock($level, $stoneBrickSlab, 3, 2, 2, $boundingBox);
		$this->placeBlock($level, $stoneBrickSlab, 3, 2, 4, $boundingBox);

		for ($i = 2; $i <= 4; $i++) {
			$this->placeBlock($level, $stoneBrickSlab, 2, 1, $i, $boundingBox);
		}

		if (!$this->hasPlacedChest && $boundingBox->isInside(new Vector3($this->getWorldX(3, 3), $this->getWorldY(2), $this->getWorldZ(3, 3)))) {
			$this->hasPlacedChest = true;
			$orientation = $this->getOrientation();
			$chestMeta = $orientation === null ? 2 : $orientation;
			$this->placeBlock($level, new BlockState(BlockIds::CHEST, $chestMeta), 3, 2, 3, $boundingBox);
		}

		return true;
	}
}
