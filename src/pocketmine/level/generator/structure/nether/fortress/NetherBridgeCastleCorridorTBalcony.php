<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class NetherBridgeCastleCorridorTBalcony extends NetherBridgePiece {

	public function __construct(int $genDepth, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -3, 0, 0, 9, 7, 9, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $boundingBox, $orientation) : null;
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$horizontalOffset = 1;
		$orientation = $this->getOrientation();
		if ($orientation === 2 || $orientation === 0) {
			$horizontalOffset = 5;
		}

		$this->generateChildLeft($piece, $pieces, $random, 0, $horizontalOffset, $random->nextBoundedInt(8) > 0);
		$this->generateChildRight($piece, $pieces, $random, 0, $horizontalOffset, $random->nextBoundedInt(8) > 0);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$netherBricks = new BlockState(BlockIds::NETHER_BRICKS, 0);
		$netherBrickFence = new BlockState(BlockIds::NETHER_BRICK_FENCE, 0);
		$air = BlockState::AIR();

		$this->generateBox($level, $boundingBox, 0, 0, 0, 8, 1, 8, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 2, 0, 8, 5, 8, $air, $air, false);
		$this->generateBox($level, $boundingBox, 0, 6, 0, 8, 6, 5, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 2, 0, 2, 5, 0, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 6, 2, 0, 8, 5, 0, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 1, 3, 0, 1, 4, 0, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 7, 3, 0, 7, 4, 0, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 0, 2, 4, 8, 2, 8, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 1, 1, 4, 2, 2, 4, $air, $air, false);
		$this->generateBox($level, $boundingBox, 6, 1, 4, 7, 2, 4, $air, $air, false);
		$this->generateBox($level, $boundingBox, 1, 3, 8, 7, 3, 8, $netherBrickFence, $netherBrickFence, false);
		$this->placeBlock($level, $netherBrickFence, 0, 3, 8, $boundingBox);
		$this->placeBlock($level, $netherBrickFence, 8, 3, 8, $boundingBox);
		$this->generateBox($level, $boundingBox, 0, 3, 6, 0, 3, 7, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 8, 3, 6, 8, 3, 7, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 0, 3, 4, 0, 5, 5, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 8, 3, 4, 8, 5, 5, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 1, 3, 5, 2, 5, 5, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 6, 3, 5, 7, 5, 5, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 1, 4, 5, 1, 5, 5, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 7, 4, 5, 7, 5, 5, $netherBrickFence, $netherBrickFence, false);

		for ($x = 0; $x <= 8; $x++) {
			for ($z = 0; $z <= 5; $z++) {
				$this->fillColumnDown($level, $netherBricks, $x, -1, $z, $boundingBox);
			}
		}

		return true;
	}

	public function getType() : string {
		return "NeCTB";
	}
}
