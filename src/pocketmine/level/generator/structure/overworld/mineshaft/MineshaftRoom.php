<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\mineshaft;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;
use function min;

class MineshaftRoom extends MineshaftPiece {
	/** @var BoundingBox[] */
	private array $childEntranceBoxes = [];

	public function __construct(int $genDepth, Random $random, int $x, int $z, int $type) {
		parent::__construct($genDepth, $type);
		$width = 7 + $random->nextBoundedInt(6);
		$height = 44 + $random->nextBoundedInt(6);
		$this->boundingBox = new BoundingBox($x, 40, $z, $x + $width, $height, $z + $width);
	}

	public function getType() : string {
		return "MSRoom";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$genDepth = $this->getGenDepth();
		$yOffset = $this->boundingBox->getYSpan() - 4;
		if ($yOffset <= 0) $yOffset = 1;

		// 北方向 (0)
		for ($x = 0; $x < $this->boundingBox->getXSpan(); $x += 4) {
			$x += $random->nextBoundedInt($this->boundingBox->getXSpan());
			if ($x + 3 > $this->boundingBox->getXSpan()) break;

			$next = MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
				$this->boundingBox->x0 + $x,
				$this->boundingBox->y0 + $random->nextBoundedInt($yOffset) + 1,
				$this->boundingBox->z0 - 1, 0, $genDepth, $this->type);
			if ($next !== null) {
				$box = $next->getBoundingBox();
				$this->childEntranceBoxes[] = new BoundingBox(
					$box->x0, $box->y0, $this->boundingBox->z0,
					$box->x1, $box->y1, $this->boundingBox->z0 + 1
				);
			}
		}

		// 南方向 (1)
		for ($x = 0; $x < $this->boundingBox->getXSpan(); $x += 4) {
			$x += $random->nextBoundedInt($this->boundingBox->getXSpan());
			if ($x + 3 > $this->boundingBox->getXSpan()) break;

			$next = MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
				$this->boundingBox->x0 + $x,
				$this->boundingBox->y0 + $random->nextBoundedInt($yOffset) + 1,
				$this->boundingBox->z1 + 1, 1, $genDepth, $this->type);
			if ($next !== null) {
				$box = $next->getBoundingBox();
				$this->childEntranceBoxes[] = new BoundingBox(
					$box->x0, $box->y0, $this->boundingBox->z1 - 1,
					$box->x1, $box->y1, $this->boundingBox->z1
				);
			}
		}

		// 西方向 (2)
		for ($z = 0; $z < $this->boundingBox->getZSpan(); $z += 4) {
			$z += $random->nextBoundedInt($this->boundingBox->getZSpan());
			if ($z + 3 > $this->boundingBox->getZSpan()) break;

			$next = MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
				$this->boundingBox->x0 - 1,
				$this->boundingBox->y0 + $random->nextBoundedInt($yOffset) + 1,
				$this->boundingBox->z0 + $z, 2, $genDepth, $this->type);
			if ($next !== null) {
				$box = $next->getBoundingBox();
				$this->childEntranceBoxes[] = new BoundingBox(
					$this->boundingBox->x0, $box->y0, $box->z0,
					$this->boundingBox->x0 + 1, $box->y1, $box->z1
				);
			}
		}

		// 东方向 (3)
		for ($z = 0; $z < $this->boundingBox->getZSpan(); $z += 4) {
			$z += $random->nextBoundedInt($this->boundingBox->getZSpan());
			if ($z + 3 > $this->boundingBox->getZSpan()) break;

			$next = MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
				$this->boundingBox->x1 + 1,
				$this->boundingBox->y0 + $random->nextBoundedInt($yOffset) + 1,
				$this->boundingBox->z0 + $z, 3, $genDepth, $this->type);
			if ($next !== null) {
				$box = $next->getBoundingBox();
				$this->childEntranceBoxes[] = new BoundingBox(
					$this->boundingBox->x1 - 1, $box->y0, $box->z0,
					$this->boundingBox->x1, $box->y1, $box->z1
				);
			}
		}
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		if ($this->edgesLiquid($level, $boundingBox)) {
			return false;
		}

		$dirt = new BlockState(BlockIds::DIRT, 0);
		$air = BlockState::AIR();

		$this->generateBox($level, $boundingBox,
			$this->boundingBox->x0, $this->boundingBox->y0, $this->boundingBox->z0,
			$this->boundingBox->x1, $this->boundingBox->y0, $this->boundingBox->z1,
			$dirt, $air, true);

		$this->generateBox($level, $boundingBox,
			$this->boundingBox->x0, $this->boundingBox->y0 + 1, $this->boundingBox->z0,
			$this->boundingBox->x1, min($this->boundingBox->y0 + 3, $this->boundingBox->y1), $this->boundingBox->z1,
			$air, $air, false);

		foreach ($this->childEntranceBoxes as $childBox) {
			$this->generateBox($level, $boundingBox,
				$childBox->x0, $childBox->y1 - 2, $childBox->z0,
				$childBox->x1, $childBox->y1, $childBox->z1,
				$air, $air, false);
		}

		$this->generateUpperHalfSphere($level, $boundingBox,
			$this->boundingBox->x0, $this->boundingBox->y0 + 4, $this->boundingBox->z0,
			$this->boundingBox->x1, $this->boundingBox->y1, $this->boundingBox->z1,
			$air, false);

		return true;
	}

	public function move(int $x, int $y, int $z) : void {
		parent::move($x, $y, $z);
		foreach ($this->childEntranceBoxes as $box) {
			$box->move($x, $y, $z);
		}
	}
}
