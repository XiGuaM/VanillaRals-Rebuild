<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;
use function max;
use function min;

class NetherBridgeCastleCorridorStairs extends NetherBridgePiece {

	public function __construct(int $genDepth, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -7, 0, 5, 14, 10, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $boundingBox, $orientation) : null;
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$this->generateChildForward($piece, $pieces, $random, 1, 0, true);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$netherBricks = new BlockState(BlockIds::NETHER_BRICKS, 0);
		$air = BlockState::AIR();
		$stairsS = new BlockState(BlockIds::NETHER_BRICKS_STAIRS, 1);

		for ($i = 0; $i <= 9; $i++) {
			$maxY = max(1, 7 - $i);
			$minY = min(max($maxY + 5, 14 - $i), 13);

			$this->generateBox($level, $boundingBox, 0, 0, $i, 4, $maxY, $i, $netherBricks, $netherBricks, false);
			$this->generateBox($level, $boundingBox, 1, $maxY + 1, $i, 3, $minY - 1, $i, $air, $air, false);

			if ($i <= 6) {
				$this->placeBlock($level, $stairsS, 1, $maxY + 1, $i, $boundingBox);
				$this->placeBlock($level, $stairsS, 2, $maxY + 1, $i, $boundingBox);
				$this->placeBlock($level, $stairsS, 3, $maxY + 1, $i, $boundingBox);
			}

			$this->generateBox($level, $boundingBox, 0, $minY, $i, 4, $minY, $i, $netherBricks, $netherBricks, false);
			$this->generateBox($level, $boundingBox, 0, $maxY + 1, $i, 0, $minY - 1, $i, $netherBricks, $netherBricks, false);
			$this->generateBox($level, $boundingBox, 4, $maxY + 1, $i, 4, $minY - 1, $i, $netherBricks, $netherBricks, false);

			if (($i & 1) === 0) {
				$netherBrickFence = new BlockState(BlockIds::NETHER_BRICK_FENCE, 0);
				$this->generateBox($level, $boundingBox, 0, $maxY + 2, $i, 0, $maxY + 3, $i, $netherBrickFence, $netherBrickFence, false);
				$this->generateBox($level, $boundingBox, 4, $maxY + 2, $i, 4, $maxY + 3, $i, $netherBrickFence, $netherBrickFence, false);
			}

			for ($x = 0; $x <= 4; $x++) {
				$this->fillColumnDown($level, $netherBricks, $x, -1, $i, $boundingBox);
			}
		}

		return true;
	}

	public function getType() : string {
		return "NeCCS";
	}
}
