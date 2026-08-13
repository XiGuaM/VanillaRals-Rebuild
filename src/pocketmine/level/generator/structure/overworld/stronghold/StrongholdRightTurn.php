<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class StrongholdRightTurn extends StrongholdPiece {

	public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($genDepth);
		$this->setOrientation($orientation);
		$this->entryDoor = $this->randomSmallDoor($random);
		$this->boundingBox = $boundingBox;
	}

	public static function createPiece(array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, -1, -1, 0, 5, 5, 5, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "SHRT";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$orientation = $this->getOrientation();
		if ($orientation !== 0 && $orientation !== 3) {
			$this->generateSmallDoorChildLeft($piece, $pieces, $random, 1, 1);
		} else {
			$this->generateSmallDoorChildRight($piece, $pieces, $random, 1, 1);
		}
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$smoothStoneSelector = new StrongholdSmoothStoneSelector();
		$air = BlockState::AIR();

		$this->generateBoxWithSelector($level, $boundingBox, 0, 0, 0, 4, 4, 4, true, $random, $smoothStoneSelector);
		$this->generateSmallDoor($level, $boundingBox, $this->entryDoor, 1, 1, 0);

		$orientation = $this->getOrientation();
		if ($orientation !== 0 && $orientation !== 3) {
			$this->generateBox($level, $boundingBox, 0, 1, 1, 0, 3, 3, $air, $air, false);
		} else {
			$this->generateBox($level, $boundingBox, 4, 1, 1, 4, 3, 3, $air, $air, false);
		}

		return true;
	}
}
