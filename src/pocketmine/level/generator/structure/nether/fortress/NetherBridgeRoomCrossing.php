<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class NetherBridgeRoomCrossing extends NetherBridgePiece {

	public function __construct(int $genDepth, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -2, 0, 0, 7, 9, 7, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $boundingBox, $orientation) : null;
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$this->generateChildForward($piece, $pieces, $random, 2, 0, false);
		$this->generateChildLeft($piece, $pieces, $random, 0, 2, false);
		$this->generateChildRight($piece, $pieces, $random, 0, 2, false);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$netherBricks = new BlockState(BlockIds::NETHER_BRICKS, 0);
		$netherBrickFence = new BlockState(BlockIds::NETHER_BRICK_FENCE, 0);
		$air = BlockState::AIR();

		$this->generateBox($level, $boundingBox, 0, 0, 0, 6, 1, 6, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 2, 0, 6, 7, 6, $air, $air, false);
		$this->generateBox($level, $boundingBox, 0, 2, 0, 1, 6, 0, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 2, 6, 1, 6, 6, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 5, 2, 0, 6, 6, 0, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 5, 2, 6, 6, 6, 6, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 2, 0, 0, 6, 1, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 2, 5, 0, 6, 6, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 6, 2, 0, 6, 6, 1, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 6, 2, 5, 6, 6, 6, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 2, 6, 0, 4, 6, 0, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 2, 5, 0, 4, 5, 0, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 2, 6, 6, 4, 6, 6, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 2, 5, 6, 4, 5, 6, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 0, 6, 2, 0, 6, 4, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 5, 2, 0, 5, 4, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 6, 6, 2, 6, 6, 4, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 6, 5, 2, 6, 5, 4, $netherBrickFence, $netherBrickFence, false);

		for ($x = 0; $x <= 6; $x++) {
			for ($z = 0; $z <= 6; $z++) {
				$this->fillColumnDown($level, $netherBricks, $x, -1, $z, $boundingBox);
			}
		}

		return true;
	}

	public function getType() : string {
		return "NeRC";
	}
}
