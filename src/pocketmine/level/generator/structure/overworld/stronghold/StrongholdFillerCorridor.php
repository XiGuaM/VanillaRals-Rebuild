<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class StrongholdFillerCorridor extends StrongholdPiece {
	private int $steps;

	public function __construct(int $genDepth, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
		$this->steps = ($orientation === 0 || $orientation === 1) ? $boundingBox->getZSpan() : $boundingBox->getXSpan();
	}

	public static function findPieceBox(array $pieces, Random $random, int $x, int $y, int $z, int $orientation) : ?BoundingBox {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -1, 0, 5, 5, 4, $orientation);
		$piece = StructurePiece::findCollisionPiece($pieces, $boundingBox);

		if ($piece !== null) {
			if ($piece->getBoundingBox()->y0 === $boundingBox->y0) {
				for ($m = 3; $m >= 1; $m--) {
					$boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -1, 0, 5, 5, $m - 1, $orientation);
					if (!$piece->getBoundingBox()->intersects($boundingBox)) {
						return BoundingBox::orientBox($x, $y, $z, -1, -1, 0, 5, 5, $m, $orientation);
					}
				}
			}
		}
		return null;
	}

	public function getType() : string {
		return "SHFC";
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$stoneBricks = new BlockState(BlockIds::STONE_BRICKS, 0);
		$air = BlockState::AIR();

		for ($z = 0; $z < $this->steps; $z++) {
			for ($x = 0; $x <= 4; $x++) {
				$this->placeBlock($level, $stoneBricks, $x, 0, $z, $boundingBox);
			}

			for ($y = 1; $y <= 3; $y++) {
				$this->placeBlock($level, $stoneBricks, 0, $y, $z, $boundingBox);
				for ($x = 1; $x <= 3; $x++) {
					$this->placeBlock($level, $air, $x, $y, $z, $boundingBox);
				}
				$this->placeBlock($level, $stoneBricks, 4, $y, $z, $boundingBox);
			}

			for ($x = 0; $x <= 4; $x++) {
				$this->placeBlock($level, $stoneBricks, $x, 4, $z, $boundingBox);
			}
		}

		return true;
	}
}
