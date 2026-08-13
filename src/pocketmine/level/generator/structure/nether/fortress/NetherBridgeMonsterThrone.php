<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

class NetherBridgeMonsterThrone extends NetherBridgePiece {
	private bool $hasPlacedSpawner = false;

	public function __construct(int $genDepth, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, int $x, int $y, int $z, int $genDepth, int $orientation) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -2, 0, 0, 7, 8, 9, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $boundingBox, $orientation) : null;
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$netherBricks = new BlockState(BlockIds::NETHER_BRICKS, 0);
		$netherBrickFence = new BlockState(BlockIds::NETHER_BRICK_FENCE, 0);
		$air = BlockState::AIR();
		$spawner = new BlockState(BlockIds::MONSTER_SPAWNER, 0);

		$this->generateBox($level, $boundingBox, 0, 2, 0, 6, 7, 7, $air, $air, false);
		$this->generateBox($level, $boundingBox, 1, 0, 0, 5, 1, 7, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 1, 2, 1, 5, 2, 7, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 1, 3, 2, 5, 3, 7, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 1, 4, 3, 5, 4, 7, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 1, 2, 0, 1, 4, 2, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 5, 2, 0, 5, 4, 2, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 1, 5, 2, 1, 5, 3, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 5, 5, 2, 5, 5, 3, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 0, 5, 3, 0, 5, 8, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 6, 5, 3, 6, 5, 8, $netherBricks, $netherBricks, false);
		$this->generateBox($level, $boundingBox, 1, 5, 8, 5, 5, 8, $netherBricks, $netherBricks, false);
		$this->placeBlock($level, $netherBrickFence, 1, 6, 3, $boundingBox);
		$this->placeBlock($level, $netherBrickFence, 5, 6, 3, $boundingBox);
		$this->placeBlock($level, $netherBrickFence, 0, 6, 3, $boundingBox);
		$this->placeBlock($level, $netherBrickFence, 6, 6, 3, $boundingBox);
		$this->generateBox($level, $boundingBox, 0, 6, 4, 0, 6, 7, $netherBrickFence, $netherBrickFence, false);
		$this->generateBox($level, $boundingBox, 6, 6, 4, 6, 6, 7, $netherBrickFence, $netherBrickFence, false);
		$this->placeBlock($level, $netherBrickFence, 0, 6, 8, $boundingBox);
		$this->placeBlock($level, $netherBrickFence, 6, 6, 8, $boundingBox);
		$this->generateBox($level, $boundingBox, 1, 6, 8, 5, 6, 8, $netherBrickFence, $netherBrickFence, false);
		$this->placeBlock($level, $netherBrickFence, 1, 7, 8, $boundingBox);
		$this->generateBox($level, $boundingBox, 2, 7, 8, 4, 7, 8, $netherBrickFence, $netherBrickFence, false);
		$this->placeBlock($level, $netherBrickFence, 5, 7, 8, $boundingBox);
		$this->placeBlock($level, $netherBrickFence, 2, 8, 8, $boundingBox);
		$this->placeBlock($level, $netherBrickFence, 3, 8, 8, $boundingBox);
		$this->placeBlock($level, $netherBrickFence, 4, 8, 8, $boundingBox);

		if (!$this->hasPlacedSpawner) {
			$vec = new Vector3($this->getWorldX(3, 5), $this->getWorldY(5), $this->getWorldZ(3, 5));
			if ($boundingBox->isInside($vec)) {
				$this->hasPlacedSpawner = true;
				$level->setBlockIdAt((int) $vec->x, (int) $vec->y, (int) $vec->z, $spawner->getId());
				$level->setBlockDataAt((int) $vec->x, (int) $vec->y, (int) $vec->z, $spawner->getMeta());
				// 设置刷怪笼实体，生成烈焰人
			}
		}

		for ($x = 0; $x <= 6; $x++) {
			for ($z = 0; $z <= 6; $z++) {
				$this->fillColumnDown($level, $netherBricks, $x, -1, $z, $boundingBox);
			}
		}

		return true;
	}

	public function getType() : string {
		return "NeMT";
	}
}
