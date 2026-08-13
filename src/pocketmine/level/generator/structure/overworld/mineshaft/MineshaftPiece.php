<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\mineshaft;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;

abstract class MineshaftPiece extends StructurePiece {
	public const TYPE_NORMAL = 0;
	public const TYPE_MESA = 1;

	public function __construct(int $genDepth, public int $type) {
		parent::__construct($genDepth);
	}

	protected function getPlanksBlock() : array {
		return $this->type === self::TYPE_MESA ? [BlockIds::PLANKS, 5] : [BlockIds::PLANKS, 0];
	}

	protected function getFenceBlock() : array {
		return $this->type === self::TYPE_MESA ? [BlockIds::FENCE, 5] : [BlockIds::FENCE, 0];
	}

	protected function isSupportingBox(ChunkManager $level, BoundingBox $boundingBox, int $x0, int $x1, int $y, int $z) : bool {
		for ($x = $x0; $x <= $x1; $x++) {
			if ($this->getBlock($level, $x, $y + 1, $z, $boundingBox)->getId() === BlockIds::AIR) {
				return false;
			}
		}
		return true;
	}
}
