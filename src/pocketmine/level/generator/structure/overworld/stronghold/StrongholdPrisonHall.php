<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class StrongholdPrisonHall extends StrongholdPiece {

	public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->entryDoor = $this->randomSmallDoor($random);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -1, 0, 9, 5, 11, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "SHPH";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$this->generateSmallDoorChildForward($piece, $pieces, $random, 1, 1);
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$smoothStoneSelector = new StrongholdSmoothStoneSelector();
		$stoneBricks = new BlockState(BlockIds::STONE_BRICKS, 0);
		$ironBars = new BlockState(BlockIds::IRON_BARS, 0);
		$air = BlockState::AIR();
		$ironDoor = new BlockState(BlockIds::IRON_DOOR_BLOCK, 0);

		$this->generateBoxWithSelector($level, $boundingBox, 0, 0, 0, 8, 4, 10, true, $random, $smoothStoneSelector);
		$this->generateSmallDoor($level, $boundingBox, $this->entryDoor, 1, 1, 0);
		$this->generateBox($level, $boundingBox, 1, 1, 10, 3, 3, 10, $air, $air, false);

		$this->generateBoxWithSelector($level, $boundingBox, 4, 1, 1, 4, 3, 1, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 4, 1, 3, 4, 3, 3, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 4, 1, 7, 4, 3, 7, false, $random, $smoothStoneSelector);
		$this->generateBoxWithSelector($level, $boundingBox, 4, 1, 9, 4, 3, 9, false, $random, $smoothStoneSelector);

		for ($y = 1; $y <= 3; $y++) {
			$this->placeBlock($level, $ironBars, 4, $y, 4, $boundingBox);
			$this->placeBlock($level, $ironBars, 4, $y, 5, $boundingBox);
			$this->placeBlock($level, $ironBars, 4, $y, 6, $boundingBox);
			$this->placeBlock($level, $ironBars, 5, $y, 5, $boundingBox);
			$this->placeBlock($level, $ironBars, 6, $y, 5, $boundingBox);
			$this->placeBlock($level, $ironBars, 7, $y, 5, $boundingBox);
		}

		$this->placeBlock($level, $ironBars, 4, 3, 2, $boundingBox);
		$this->placeBlock($level, $ironBars, 4, 3, 8, $boundingBox);

		$this->placeBlock($level, $ironDoor, 4, 1, 2, $boundingBox);
		$this->placeBlock($level, new BlockState($ironDoor->getId(), 8), 4, 2, 2, $boundingBox);
		$this->placeBlock($level, $ironDoor, 4, 1, 8, $boundingBox);
		$this->placeBlock($level, new BlockState($ironDoor->getId(), 8), 4, 2, 8, $boundingBox);

		return true;
	}
}
