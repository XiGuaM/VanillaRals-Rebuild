<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class NetherBridgeCastleStalkRoom extends NetherBridgePiece {

	public function __construct(int $genDepth, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -5, -3, 0, 13, 14, 13, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $boundingBox, $orientation) : null;
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$this->generateChildForward($piece, $pieces, $random, 5, 3, true);
		$this->generateChildForward($piece, $pieces, $random, 5, 11, true);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$netherBricks = new BlockState(BlockIds::NETHER_BRICKS, 0);
		$netherBrickFence = new BlockState(BlockIds::NETHER_BRICK_FENCE, 0);
		$air = BlockState::AIR();
		$soulSand = new BlockState(BlockIds::SOUL_SAND, 0);
		$netherWart = new BlockState(BlockIds::NETHER_WART_BLOCK, 0);
		$stairsN = new BlockState(BlockIds::NETHER_BRICKS_STAIRS, 0);
		$stairsW = new BlockState(BlockIds::NETHER_BRICKS_STAIRS, 2);
		$stairsE = new BlockState(BlockIds::NETHER_BRICKS_STAIRS, 1);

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

		// 楼梯
		for ($y = 0; $y <= 6; $y++) {
			$z = $y + 4;
			for ($x = 5; $x <= 7; $x++) {
				$this->placeBlock($level, $stairsN, $x, 5 + $y, $z, $boundingBox);
			}

			if ($z >= 5 && $z <= 8) {
				$this->generateBox($level, $boundingBox, 5, 5, $z, 7, $y + 4, $z, $netherBricks, $netherBricks, false);
			} elseif ($z >= 9) {
				$this->generateBox($level, $boundingBox, 5, 8, $z, 7, $y + 4, $z, $netherBricks, $netherBricks, false);
			}

			if ($y >= 1) {
				$this->generateBox($level, $boundingBox, 5, 6 + $y, $z, 7, 9 + $y, $z, $air, $air, false);
			}
		}

		for ($x = 5; $x <= 7; $x++) {
			$this->placeBlock($level, $stairsN, $x, 12, 11, $boundingBox);
		}

		$this->generateBox($level, $boundingBox, 5, 6, 7, 5, 7, 7, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 7, 6, 7, 7, 7, 7, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 5, 13, 12, 7, 13, 12, $air, $air, false);

		// 灵魂沙和地狱疣区域
		$this->generateBox($level, $boundingBox, 2, 5, 2, 3, 5, 3, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 2, 5, 9, 3, 5, 10, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 2, 5, 4, 2, 5, 8, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 9, 5, 2, 10, 5, 3, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 9, 5, 9, 10, 5, 10, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 10, 5, 4, 10, 5, 8, $netherBricks, $netherBricks, false);

		$this->placeBlock($level, $stairsW, 4, 5, 2, $boundingBox);
		$this->placeBlock($level, $stairsW, 4, 5, 3, $boundingBox);
		$this->placeBlock($level, $stairsW, 4, 5, 9, $boundingBox);
		$this->placeBlock($level, $stairsW, 4, 5, 10, $boundingBox);
		$this->placeBlock($level, $stairsE, 8, 5, 2, $boundingBox);
		$this->placeBlock($level, $stairsE, 8, 5, 3, $boundingBox);
		$this->placeBlock($level, $stairsE, 8, 5, 9, $boundingBox);
		$this->placeBlock($level, $stairsE, 8, 5, 10, $boundingBox);

		$this->generateBox($level, $boundingBox, 3, 4, 4, 4, 4, 8, $soulSand, $soulSand, false);
		$this->generateBox($level, $boundingBox, 8, 4, 4, 9, 4, 8, $soulSand, $soulSand, false);
		$this->generateBox($level, $boundingBox, 3, 5, 4, 4, 5, 8, $netherWart, $netherWart, false);
		$this->generateBox($level, $boundingBox, 8, 5, 4, 9, 5, 8, $netherWart, $netherWart, false);

		// 地基
		$this->generateBox($level, $boundingBox, 4, 2, 0, 8, 2, 12, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 2, 4, 12, 2, 8, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 4, 0, 0, 8, 1, 3, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 4, 0, 9, 8, 1, 12, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 0, 4, 3, 1, 8, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 9, 0, 4, 12, 1, 8, $netherBricks, $netherBricks, false);

		for ($x = 4; $x <= 8; $x++) {
			for ($z = 0; $z <= 2; $z++) {
				$this->fillColumnDown($level, $netherBricks, $x, -1, $z, $boundingBox);
				$this->fillColumnDown($level, $netherBricks, $x, -1, 12 - $z, $boundingBox);
			}
		}

		for ($x = 0; $x <= 2; $x++) {
			for ($z = 4; $z <= 8; $z++) {
				$this->fillColumnDown($level, $netherBricks, $x, -1, $z, $boundingBox);
				$this->fillColumnDown($level, $netherBricks, 12 - $x, -1, $z, $boundingBox);
			}
		}

		return true;
	}

	public function getType() : string {
		return "NeCSR";
	}
}
