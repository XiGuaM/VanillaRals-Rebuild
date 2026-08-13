<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class NetherBridgeCastleEntrance extends NetherBridgePiece {

	public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -5, -3, 0, 13, 14, 13, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$this->generateChildForward($piece, $pieces, $random, 5, 3, true);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$netherBricks = new BlockState(BlockIds::NETHER_BRICKS, 0);
		$netherBrickFence = new BlockState(BlockIds::NETHER_BRICK_FENCE, 0);
		$air = BlockState::AIR();
		$lava = new BlockState(BlockIds::LAVA, 0);

		$this->generateBox($level, $boundingBox, 0, 3, 0, 12, 4, 12, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 5, 0, 12, 13, 12, $air, $air, false);
		$this->generateBox($level, $boundingBox, 0, 5, 0, 1, 12, 12, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 11, 5, 0, 12, 12, 12, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 2, 5, 11, 4, 12, 12, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 8, 5, 11, 10, 12, 12, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 5, 9, 11, 7, 12, 12, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 2, 5, 0, 4, 12, 1, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 8, 5, 0, 10, 12, 1, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 5, 9, 0, 7, 12, 1, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 2, 11, 2, 10, 12, 10, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 5, 8, 0, 7, 8, 0, $netherBrickFence, $netherBrickFence, false);

		for ($i = 1; $i <= 11; $i += 2) {
			$this->generateBox($level, $boundingBox, $i, 10, 0, $i, 11, 0, $netherBrickFence, $netherBrickFence, false);
			$this->generateBox($level, $boundingBox, $i, 10, 12, $i, 11, 12, $netherBrickFence, $netherBrickFence, false);
			$this->generateBox($level, $boundingBox, 0, 10, $i, 0, 11, $i, $netherBrickFence, $netherBrickFence, false);
			$this->generateBox($level, $boundingBox, 12, 10, $i, 12, 11, $i, $netherBrickFence, $netherBrickFence, false);
			$this->placeBlock($level, $netherBricks, $i, 13, 0, $boundingBox);
			$this->placeBlock($level, $netherBricks, $i, 13, 12, $boundingBox);
			$this->placeBlock($level, $netherBricks, 0, 13, $i, $boundingBox);
			$this->placeBlock($level, $netherBricks, 12, 13, $i, $boundingBox);

			if ($i != 11) {
				$this->placeBlock($level, $netherBrickFence, $i + 1, 13, 0, $boundingBox);
				$this->placeBlock($level, $netherBrickFence, $i + 1, 13, 12, $boundingBox);
				$this->placeBlock($level, $netherBrickFence, 0, 13, $i + 1, $boundingBox);
				$this->placeBlock($level, $netherBrickFence, 12, 13, $i + 1, $boundingBox);
			}
		}

		$this->placeBlock($level, $netherBrickFence, 0, 13, 0, $boundingBox);
		$this->placeBlock($level, $netherBrickFence, 0, 13, 12, $boundingBox);
		$this->placeBlock($level, $netherBrickFence, 12, 13, 12, $boundingBox);
		$this->placeBlock($level, $netherBrickFence, 12, 13, 0, $boundingBox);

		for ($z = 3; $z <= 9; $z += 2) {
			$this->generateBox($level, $boundingBox, 1, 7, $z, 1, 8, $z, $netherBrickFence, $netherBrickFence, false);
			$this->generateBox($level, $boundingBox, 11, 7, $z, 11, 8, $z, $netherBrickFence, $netherBrickFence, false);
		}

		$this->generateBox($level, $boundingBox, 4, 2, 0, 8, 2, 12, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 2, 4, 12, 2, 8, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 4, 0, 0, 8, 1, 3, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 4, 0, 9, 8, 1, 12, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 0, 4, 3, 1, 8, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 9, 0, 4, 12, 1, 8, $netherBricks, $netherBricks, false);

		for ($x = 4; $x <= 8; $x++) {
			for ($l = 0; $l <= 2; $l++) {
				$this->fillColumnDown($level, $netherBricks, $x, -1, $l, $boundingBox);
				$this->fillColumnDown($level, $netherBricks, $x, -1, 12 - $l, $boundingBox);
			}
		}

		for ($x = 0; $x <= 2; $x++) {
			for ($n = 4; $n <= 8; $n++) {
				$this->fillColumnDown($level, $netherBricks, $x, -1, $n, $boundingBox);
				$this->fillColumnDown($level, $netherBricks, 12 - $x, -1, $n, $boundingBox);
			}
		}

		$this->generateBox($level, $boundingBox, 5, 5, 5, 7, 5, 7, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 6, 1, 6, 6, 4, 6, $air, $air, false);
		$this->placeBlock($level, $netherBricks, 6, 0, 6, $boundingBox);
		$this->placeBlock($level, $lava, 6, 5, 6, $boundingBox);

		return true;
	}

	public function getType() : string {
		return "NeCE";
	}
}
