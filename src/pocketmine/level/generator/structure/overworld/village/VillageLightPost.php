<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class VillageLightPost extends VillagePiece {

	public function __construct(?VillageStart $start, int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($start, $genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
	}

	public static function findPieceBox(VillageStart $start, array $pieces, Random $random, int $x, int $y, int $z, int $orientation) : ?BoundingBox {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, 0, 0, 0, 3, 4, 2, $orientation);
		return StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ? $boundingBox : null;
	}

	public function getType() : string {
		return "ViL";
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		if ($this->horizPos < 0) {
			$this->horizPos = $this->getAverageGroundHeight($level, $boundingBox);
			if ($this->horizPos < 0) {
				return true;
			}
			$this->boundingBox->move(0, $this->horizPos - $this->boundingBox->y1 + 3, 0);
		}

		$fence = $this->getSpecificBlock(new BlockState(BlockIds::FENCE, 0));
		$blackWool = new BlockState(BlockIds::WOOL, 15);
		$air = BlockState::AIR();

		$this->generateBox($level, $boundingBox, 0, 0, 0, 2, 3, 1, $air, $air, false);
		$this->placeBlock($level, $fence, 1, 0, 0, $boundingBox);
		$this->placeBlock($level, $fence, 1, 1, 0, $boundingBox);
		$this->placeBlock($level, $fence, 1, 2, 0, $boundingBox);
		$this->placeBlock($level, $blackWool, 1, 3, 0, $boundingBox);

		$this->placeTorch($level, 3, 2, 3, 0, $boundingBox);
		$this->placeTorch($level, 0, 1, 3, 1, $boundingBox);
		$this->placeTorch($level, 2, 0, 3, 0, $boundingBox);
		$this->placeTorch($level, 1, 1, 3, -1, $boundingBox);

		return true;
	}
}
