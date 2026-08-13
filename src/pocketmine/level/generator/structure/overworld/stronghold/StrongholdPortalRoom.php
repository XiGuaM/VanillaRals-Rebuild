<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

class StrongholdPortalRoom extends StrongholdPiece {
	private bool $hasPlacedSpawner = false;

	public function __construct(int $genDepth, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -4, -1, 0, 11, 8, 16, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "SHPR";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		if ($piece !== null) {
			$piece->portalRoomPiece = $this;
		}
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$smoothStoneSelector = new StrongholdSmoothStoneSelector();
		$ironBars = new BlockState(BlockIds::IRON_BARS, 0);
		$lava = new BlockState(BlockIds::LAVA, 0);
		$stairsN = new BlockState(BlockIds::STONE_BRICK_STAIRS, 0);
		$endPortalFrame = new BlockState(BlockIds::END_PORTAL_FRAME, 0);
		$endPortal = new BlockState(BlockIds::END_PORTAL, 0);
		$spawner = new BlockState(BlockIds::MONSTER_SPAWNER, 0);
		$air = BlockState::AIR();

		$this->generateBoxWithSelector($level, $boundingBox, 0, 0, 0, 10, 7, 15, false, $random, $smoothStoneSelector);
		$this->generateSmallDoor($level, $boundingBox, StrongholdPiece::DOOR_GRATES, 4, 1, 0);

		$y = 6;
		$this->generateBoxWithSelector($level, $boundingBox, 1, $y, 1, 1, $y, 14, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 9, $y, 1, 9, $y, 14, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 2, $y, 1, 8, $y, 2, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 2, $y, 14, 8, $y, 14, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 1, 1, 1, 2, 1, 4, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 8, 1, 1, 9, 1, 4, false, $random, $smoothStoneSelector);
		$this->generateBox($level, $boundingBox, 1, 1, 1, 1, 1, 3, $lava, $lava, false);
		$this->generateBox($level, $boundingBox, 9, 1, 1, 9, 1, 3, $lava, $lava, false);
		$this->generateBoxWithSelector($level, $boundingBox, 3, 1, 8, 7, 1, 12, false, $random, $smoothStoneSelector);
		$this->generateBox($level, $boundingBox, 4, 1, 9, 6, 1, 11, $lava, $lava, false);

		for ($z = 3; $z < 14; $z += 2) {
			$this->generateBox($level, $boundingBox, 0, 3, $z, 0, 4, $z, $ironBars, $ironBars, false);
			$this->generateBox($level, $boundingBox, 10, 3, $z, 10, 4, $z, $ironBars, $ironBars, false);
		}
		for ($x = 2; $x < 9; $x += 2) {
			$this->generateBox($level, $boundingBox, $x, 3, 15, $x, 4, 15, $ironBars, $ironBars, false);
		}

		$this->generateBoxWithSelector($level, $boundingBox, 4, 1, 5, 6, 1, 7, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 4, 2, 6, 6, 2, 7, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 4, 3, 7, 6, 3, 7, false, $random, $smoothStoneSelector);

		for ($x = 4; $x <= 6; $x++) {
			$this->placeBlock($level, $stairsN, $x, 1, 4, $boundingBox);
			$this->placeBlock($level, $stairsN, $x, 2, 5, $boundingBox);
			$this->placeBlock($level, $stairsN, $x, 3, 6, $boundingBox);
		}

		// 末地传送门框架
		$hasEye = [];
		$actived = true;
		for ($i = 0; $i < 12; $i++) {
			$hasEye[$i] = $random->nextBoundedInt(100) > 90;
			$actived = $actived && $hasEye[$i];
		}

		$this->placeBlock($level, $hasEye[0] ? new BlockState(BlockIds::END_PORTAL_FRAME, 3 | 4) : new BlockState(BlockIds::END_PORTAL_FRAME, 3), 4, 3, 8, $boundingBox);
		$this->placeBlock($level, $hasEye[1] ? new BlockState(BlockIds::END_PORTAL_FRAME, 3 | 4) : new BlockState(BlockIds::END_PORTAL_FRAME, 3), 5, 3, 8, $boundingBox);
		$this->placeBlock($level, $hasEye[2] ? new BlockState(BlockIds::END_PORTAL_FRAME, 3 | 4) : new BlockState(BlockIds::END_PORTAL_FRAME, 3), 6, 3, 8, $boundingBox);
		$this->placeBlock($level, $hasEye[3] ? new BlockState(BlockIds::END_PORTAL_FRAME, 1 | 4) : new BlockState(BlockIds::END_PORTAL_FRAME, 1), 4, 3, 12, $boundingBox);
		$this->placeBlock($level, $hasEye[4] ? new BlockState(BlockIds::END_PORTAL_FRAME, 1 | 4) : new BlockState(BlockIds::END_PORTAL_FRAME, 1), 5, 3, 12, $boundingBox);
		$this->placeBlock($level, $hasEye[5] ? new BlockState(BlockIds::END_PORTAL_FRAME, 1 | 4) : new BlockState(BlockIds::END_PORTAL_FRAME, 1), 6, 3, 12, $boundingBox);
		$this->placeBlock($level, $hasEye[6] ? new BlockState(BlockIds::END_PORTAL_FRAME, 2 | 4) : new BlockState(BlockIds::END_PORTAL_FRAME, 2), 3, 3, 9, $boundingBox);
		$this->placeBlock($level, $hasEye[7] ? new BlockState(BlockIds::END_PORTAL_FRAME, 2 | 4) : new BlockState(BlockIds::END_PORTAL_FRAME, 2), 3, 3, 10, $boundingBox);
		$this->placeBlock($level, $hasEye[8] ? new BlockState(BlockIds::END_PORTAL_FRAME, 2 | 4) : new BlockState(BlockIds::END_PORTAL_FRAME, 2), 3, 3, 11, $boundingBox);
		$this->placeBlock($level, $hasEye[9] ? new BlockState(BlockIds::END_PORTAL_FRAME, 0 | 4) : new BlockState(BlockIds::END_PORTAL_FRAME, 0), 7, 3, 9, $boundingBox);
		$this->placeBlock($level, $hasEye[10] ? new BlockState(BlockIds::END_PORTAL_FRAME, 0 | 4) : new BlockState(BlockIds::END_PORTAL_FRAME, 0), 7, 3, 10, $boundingBox);
		$this->placeBlock($level, $hasEye[11] ? new BlockState(BlockIds::END_PORTAL_FRAME, 0 | 4) : new BlockState(BlockIds::END_PORTAL_FRAME, 0), 7, 3, 11, $boundingBox);

		if ($actived) {
			for ($x = 4; $x <= 6; $x++) {
				for ($z = 9; $z <= 11; $z++) {
					$this->placeBlock($level, $endPortal, $x, 3, $z, $boundingBox);
				}
			}
		}

		if (!$this->hasPlacedSpawner) {
			$vec = new Vector3($this->getWorldX(5, 6), $this->getWorldY(3), $this->getWorldZ(5, 6));
			if ($boundingBox->isInside($vec)) {
				$this->hasPlacedSpawner = true;
				$level->setBlockIdAt((int) $vec->x, (int) $vec->y, (int) $vec->z, $spawner->getId());
				$level->setBlockDataAt((int) $vec->x, (int) $vec->y, (int) $vec->z, $spawner->getMeta());
			}
		}

		return true;
	}
}
