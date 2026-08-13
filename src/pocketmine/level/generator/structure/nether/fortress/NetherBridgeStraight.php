<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class NetherBridgeStraight extends NetherBridgePiece {

	public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -3, 0, 5, 10, 19, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$this->generateChildForward($piece, $pieces, $random, 1, 3, false);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$netherBricks = new BlockState(BlockIds::NETHER_BRICKS, 0);
		$netherBrickFence = new BlockState(BlockIds::NETHER_BRICK_FENCE, 0);
		$air = BlockState::AIR();

		$this->generateBox($level, $boundingBox, 0, 3, 0, 4, 4, 18, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 1, 5, 0, 3, 7, 18, $air, $air, false);
		$this->generateBox($level, $boundingBox, 0, 5, 0, 0, 5, 18, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 4, 5, 0, 4, 5, 18, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 2, 0, 4, 2, 5, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 2, 13, 4, 2, 18, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 0, 0, 4, 1, 3, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 0, 15, 4, 1, 18, $netherBricks, $netherBricks, false);

		for ($x = 0; $x <= 4; $x++) {
			for ($z = 0; $z <= 2; $z++) {
				$this->fillColumnDown($level, $netherBricks, $x, -1, $z, $boundingBox);
				$this->fillColumnDown($level, $netherBricks, $x, -1, 18 - $z, $boundingBox);
			}
		}

		$this->generateBox($level, $boundingBox, 0, 1, 1, 0, 4, 1, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 0, 3, 4, 0, 4, 4, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 0, 3, 14, 0, 4, 14, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 0, 1, 17, 0, 4, 17, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 4, 1, 1, 4, 4, 1, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 4, 3, 4, 4, 4, 4, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 4, 3, 14, 4, 4, 14, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 4, 1, 17, 4, 4, 17, $netherBrickFence, $netherBrickFence, false);

		return true;
	}

	public function getType() : string {
		return "NeBS";
	}
}
