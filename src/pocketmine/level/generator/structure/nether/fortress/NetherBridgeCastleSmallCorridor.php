<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class NetherBridgeCastleSmallCorridor extends NetherBridgePiece {

	public function __construct(int $genDepth, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -1, 0, 0, 5, 7, 5, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $boundingBox, $orientation) : null;
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$this->generateChildForward($piece, $pieces, $random, 1, 0, true);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$netherBricks = new BlockState(BlockIds::NETHER_BRICKS, 0);
		$netherBrickFence = new BlockState(BlockIds::NETHER_BRICK_FENCE, 0);
		$air = BlockState::AIR();

		$this->generateBox($level, $boundingBox, 0, 0, 0, 4, 1, 4, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 2, 0, 4, 5, 4, $air, $air, false);
		$this->generateBox($level, $boundingBox, 0, 2, 0, 0, 5, 4, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 4, 2, 0, 4, 5, 4, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 3, 1, 0, 4, 1, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 0, 3, 3, 0, 4, 3, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 4, 3, 1, 4, 4, 1, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 4, 3, 3, 4, 4, 3, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 0, 6, 0, 4, 6, 4, $netherBricks, $netherBricks, false);

		for ($x = 0; $x <= 4; $x++) {
			for ($z = 0; $z <= 4; $z++) {
				$this->fillColumnDown($level, $netherBricks, $x, -1, $z, $boundingBox);
			}
		}

		return true;
	}

	public function getType() : string {
		return "NeSC";
	}
}
