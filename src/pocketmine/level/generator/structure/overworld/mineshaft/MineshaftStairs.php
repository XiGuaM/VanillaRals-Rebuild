<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\mineshaft;

use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class MineshaftStairs extends MineshaftPiece {

	public function __construct(int $genDepth, BoundingBox $boundingBox, int $orientation, int $type) {
		parent::__construct($genDepth, $type);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function findStairs(array $pieces, Random $random, int $x, int $y, int $z, int $orientation) : ?BoundingBox {
		$boundingBox = new BoundingBox($x, $y - 5, $z, $x, $y + 2, $z);

		switch ($orientation) {
			case 1:
				$boundingBox->x1 = $x + 2;
				$boundingBox->z1 = $z + 8;
				break;
			case 2:
				$boundingBox->x0 = $x - 8;
				$boundingBox->z1 = $z + 2;
				break;
			case 3:
				$boundingBox->x1 = $x + 8;
				$boundingBox->z1 = $z + 2;
				break;
			default:
				$boundingBox->x1 = $x + 2;
				$boundingBox->z0 = $z - 8;
		}

		return StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ? $boundingBox : null;
	}

	public function getType() : string {
		return "MSStairs";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$genDepth = $this->getGenDepth();
		$orientation = $this->getOrientation();

		if ($orientation !== null) {
			match ($orientation) {
				1 => MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0, $this->boundingBox->y0, $this->boundingBox->z1 + 1, 1, $genDepth, $this->type),
				2 => MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 - 1, $this->boundingBox->y0, $this->boundingBox->z0, 2, $genDepth, $this->type),
				3 => MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x1 + 1, $this->boundingBox->y0, $this->boundingBox->z0, 3, $genDepth, $this->type),
				default => MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0, $this->boundingBox->y0, $this->boundingBox->z0 - 1, 0, $genDepth, $this->type),
			};
		}
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		if ($this->edgesLiquid($level, $boundingBox)) {
			return false;
		}

		$air = BlockState::AIR();

		$this->generateBox($level, $boundingBox, 0, 5, 0, 2, 7, 1, $air, $air, false);
		$this->generateBox($level, $boundingBox, 0, 0, 7, 2, 2, 8, $air, $air, false);

		for ($i = 0; $i < 5; $i++) {
			$this->generateBox($level, $boundingBox, 0, 5 - $i - ($i < 4 ? 1 : 0), 2 + $i, 2, 7 - $i, 2 + $i, $air, $air, false);
		}

		return true;
	}
}
