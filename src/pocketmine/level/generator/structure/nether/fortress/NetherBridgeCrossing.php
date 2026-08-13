<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;
use function is_int;

class NetherBridgeCrossing extends NetherBridgePiece {

	public function __construct($param1, $param2 = null, $param3 = null) {
		if ($param1 instanceof Random && is_int($param2) && is_int($param3)) {
			parent::__construct(0);
			$this->setOrientation($param1->nextBoundedInt(4));
			$this->boundingBox = new BoundingBox($param2, 64, $param3, $param2 + 18, 73, $param3 + 18);
		} elseif (is_int($param1) && $param2 instanceof BoundingBox && is_int($param3)) {
			parent::__construct($param1);
			$this->setOrientation($param3);
			$this->boundingBox = $param2;
		} else {
			throw new InvalidArgumentException('Invalid constructor arguments');
		}
	}

	public static function createPiece(array $pieces, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -8, -3, 0, 19, 10, 19, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $boundingBox, $orientation) : null;
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$this->generateChildForward($piece, $pieces, $random, 8, 3, false);
		$this->generateChildLeft($piece, $pieces, $random, 3, 8, false);
		$this->generateChildRight($piece, $pieces, $random, 3, 8, false);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$netherBricks = new BlockState(BlockIds::NETHER_BRICKS, 0);
		$air = BlockState::AIR();

		$this->generateBox($level, $boundingBox, 7, 3, 0, 11, 4, 18, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 3, 7, 18, 4, 11, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 8, 5, 0, 10, 7, 18, $air, $air, false);
		$this->generateBox($level, $boundingBox, 0, 5, 8, 18, 7, 10, $air, $air, false);
		$this->generateBox($level, $boundingBox, 7, 5, 0, 7, 5, 7, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 7, 5, 11, 7, 5, 18, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 11, 5, 0, 11, 5, 7, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 11, 5, 11, 11, 5, 18, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 5, 7, 7, 5, 7, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 11, 5, 7, 18, 5, 7, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 5, 11, 7, 5, 11, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 11, 5, 11, 18, 5, 11, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 7, 2, 0, 11, 2, 5, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 7, 2, 13, 11, 2, 18, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 7, 0, 0, 11, 1, 3, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 7, 0, 15, 11, 1, 18, $netherBricks, $netherBricks, false);

		for ($x = 7; $x <= 11; $x++) {
			for ($z = 0; $z <= 2; $z++) {
				$this->fillColumnDown($level, $netherBricks, $x, -1, $z, $boundingBox);
				$this->fillColumnDown($level, $netherBricks, $x, -1, 18 - $z, $boundingBox);
			}
		}

		$this->generateBox($level, $boundingBox, 0, 2, 7, 5, 2, 11, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 13, 2, 7, 18, 2, 11, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 0, 7, 3, 1, 11, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 15, 0, 7, 18, 1, 11, $netherBricks, $netherBricks, false);

		for ($x = 0; $x <= 2; $x++) {
			for ($z = 7; $z <= 11; $z++) {
				$this->fillColumnDown($level, $netherBricks, $x, -1, $z, $boundingBox);
				$this->fillColumnDown($level, $netherBricks, 18 - $x, -1, $z, $boundingBox);
			}
		}

		return true;
	}

	public function getType() : string {
		return "NeBCr";
	}
}
