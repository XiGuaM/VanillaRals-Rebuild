<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class NetherBridgeEndFiller extends NetherBridgePiece {
	private int $selfSeed;

	public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
		$this->selfSeed = $random->nextInt();
	}

	public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -3, 0, 5, 10, 8, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$rand = new Random($this->selfSeed);
		$netherBricks = new BlockState(BlockIds::NETHER_BRICKS, 0);

		for ($x = 0; $x <= 4; $x++) {
			for ($y = 3; $y <= 4; $y++) {
				$this->generateBox($level, $boundingBox, $x, $y, 0, $x, $y, $rand->nextBoundedInt(8), $netherBricks, $netherBricks, false);
			}
		}

		$this->generateBox($level, $boundingBox, 0, 5, 0, 0, 5, $rand->nextBoundedInt(8), $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 4, 5, 0, 4, 5, $rand->nextBoundedInt(8), $netherBricks, $netherBricks, false);

		for ($x = 0; $x <= 4; $x++) {
			$this->generateBox($level, $boundingBox, $x, 2, 0, $x, 2, $rand->nextBoundedInt(5), $netherBricks, $netherBricks, false);
		}

		for ($x = 0; $x <= 4; $x++) {
			for ($y = 0; $y <= 1; $y++) {
				$this->generateBox($level, $boundingBox, $x, $y, 0, $x, $y, $rand->nextBoundedInt(3), $netherBricks, $netherBricks, false);
			}
		}

		return true;
	}

	public function getType() : string {
		return "NeBEF";
	}
}
