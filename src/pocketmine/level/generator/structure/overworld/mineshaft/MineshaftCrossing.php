<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\mineshaft;

use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class MineshaftCrossing extends MineshaftPiece {
	private bool $isTwoFloored;

	public function __construct(int $genDepth, BoundingBox $boundingBox, private int $direction, int $type) {
		parent::__construct($genDepth, $type);
		$this->boundingBox = $boundingBox;
		$this->isTwoFloored = $boundingBox->getYSpan() > 3;
	}

	public static function findCrossing(array $pieces, Random $random, int $x, int $y, int $z, int $orientation) : ?BoundingBox {
		$boundingBox = new BoundingBox($x, $y, $z, $x, $y + 2, $z);
		if ($random->nextBoundedInt(4) === 0) {
			$boundingBox->y1 += 4;
		}

		switch ($orientation) {
			case 1:
				$boundingBox->x0 = $x - 1;
				$boundingBox->x1 = $x + 3;
				$boundingBox->z1 = $z + 4;
				break;
			case 2:
				$boundingBox->x0 = $x - 4;
				$boundingBox->z0 = $z - 1;
				$boundingBox->z1 = $z + 3;
				break;
			case 3:
				$boundingBox->x1 = $x + 4;
				$boundingBox->z0 = $z - 1;
				$boundingBox->z1 = $z + 3;
				break;
			default:
				$boundingBox->x0 = $x - 1;
				$boundingBox->x1 = $x + 3;
				$boundingBox->z0 = $z - 4;
		}

		return StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ? $boundingBox : null;
	}

	public function getType() : string {
		return "MSCrossing";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$genDepth = $this->getGenDepth();
		switch ($this->direction) {
			case 1:
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 + 1, $this->boundingBox->y0, $this->boundingBox->z1 + 1, 1, $genDepth, $this->type);
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 - 1, $this->boundingBox->y0, $this->boundingBox->z0 + 1, 2, $genDepth, $this->type);
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x1 + 1, $this->boundingBox->y0, $this->boundingBox->z0 + 1, 3, $genDepth, $this->type);
				break;
			case 2:
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 + 1, $this->boundingBox->y0, $this->boundingBox->z0 - 1, 0, $genDepth, $this->type);
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 + 1, $this->boundingBox->y0, $this->boundingBox->z1 + 1, 1, $genDepth, $this->type);
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 - 1, $this->boundingBox->y0, $this->boundingBox->z0 + 1, 2, $genDepth, $this->type);
				break;
			case 3:
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 + 1, $this->boundingBox->y0, $this->boundingBox->z0 - 1, 0, $genDepth, $this->type);
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 + 1, $this->boundingBox->y0, $this->boundingBox->z1 + 1, 1, $genDepth, $this->type);
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x1 + 1, $this->boundingBox->y0, $this->boundingBox->z0 + 1, 3, $genDepth, $this->type);
				break;
			default:
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 + 1, $this->boundingBox->y0, $this->boundingBox->z0 - 1, 0, $genDepth, $this->type);
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 - 1, $this->boundingBox->y0, $this->boundingBox->z0 + 1, 2, $genDepth, $this->type);
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x1 + 1, $this->boundingBox->y0, $this->boundingBox->z0 + 1, 3, $genDepth, $this->type);
		}

		if ($this->isTwoFloored) {
			if ($random->nextBoolean()) {
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 + 1, $this->boundingBox->y0 + 4, $this->boundingBox->z0 - 1, 0, $genDepth, $this->type);
			}
			if ($random->nextBoolean()) {
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 - 1, $this->boundingBox->y0 + 4, $this->boundingBox->z0 + 1, 2, $genDepth, $this->type);
			}
			if ($random->nextBoolean()) {
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x1 + 1, $this->boundingBox->y0 + 4, $this->boundingBox->z0 + 1, 3, $genDepth, $this->type);
			}
			if ($random->nextBoolean()) {
				MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
					$this->boundingBox->x0 + 1, $this->boundingBox->y0 + 4, $this->boundingBox->z1 + 1, 1, $genDepth, $this->type);
			}
		}
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		if ($this->edgesLiquid($level, $boundingBox)) {
			return false;
		}

		$air = BlockState::AIR();
		$planks = new BlockState($this->getPlanksBlock()[0], $this->getPlanksBlock()[1]);

		if ($this->isTwoFloored) {
			$this->generateBox($level, $boundingBox,
				$this->boundingBox->x0 + 1, $this->boundingBox->y0, $this->boundingBox->z0,
				$this->boundingBox->x1 - 1, $this->boundingBox->y0 + 2, $this->boundingBox->z1,
				$air, $air, false);
			$this->generateBox($level, $boundingBox,
				$this->boundingBox->x0, $this->boundingBox->y0, $this->boundingBox->z0 + 1,
				$this->boundingBox->x1, $this->boundingBox->y0 + 2, $this->boundingBox->z1 - 1,
				$air, $air, false);
			$this->generateBox($level, $boundingBox,
				$this->boundingBox->x0 + 1, $this->boundingBox->y1 - 2, $this->boundingBox->z0,
				$this->boundingBox->x1 - 1, $this->boundingBox->y1, $this->boundingBox->z1,
				$air, $air, false);
			$this->generateBox($level, $boundingBox,
				$this->boundingBox->x0, $this->boundingBox->y1 - 2, $this->boundingBox->z0 + 1,
				$this->boundingBox->x1, $this->boundingBox->y1, $this->boundingBox->z1 - 1,
				$air, $air, false);
			$this->generateBox($level, $boundingBox,
				$this->boundingBox->x0 + 1, $this->boundingBox->y0 + 3, $this->boundingBox->z0 + 1,
				$this->boundingBox->x1 - 1, $this->boundingBox->y0 + 3, $this->boundingBox->z1 - 1,
				$air, $air, false);
		} else {
			$this->generateBox($level, $boundingBox,
				$this->boundingBox->x0 + 1, $this->boundingBox->y0, $this->boundingBox->z0,
				$this->boundingBox->x1 - 1, $this->boundingBox->y1, $this->boundingBox->z1,
				$air, $air, false);
			$this->generateBox($level, $boundingBox,
				$this->boundingBox->x0, $this->boundingBox->y0, $this->boundingBox->z0 + 1,
				$this->boundingBox->x1, $this->boundingBox->y1, $this->boundingBox->z1 - 1,
				$air, $air, false);
		}

		$this->placeSupportPillar($level, $boundingBox, $this->boundingBox->x0 + 1, $this->boundingBox->y0, $this->boundingBox->z0 + 1, $this->boundingBox->y1);
		$this->placeSupportPillar($level, $boundingBox, $this->boundingBox->x0 + 1, $this->boundingBox->y0, $this->boundingBox->z1 - 1, $this->boundingBox->y1);
		$this->placeSupportPillar($level, $boundingBox, $this->boundingBox->x1 - 1, $this->boundingBox->y0, $this->boundingBox->z0 + 1, $this->boundingBox->y1);
		$this->placeSupportPillar($level, $boundingBox, $this->boundingBox->x1 - 1, $this->boundingBox->y0, $this->boundingBox->z1 - 1, $this->boundingBox->y1);

		for ($x = $this->boundingBox->x0; $x <= $this->boundingBox->x1; $x++) {
			for ($z = $this->boundingBox->z0; $z <= $this->boundingBox->z1; $z++) {
				if ($this->getBlock($level, $x, $this->boundingBox->y0 - 1, $z, $boundingBox)->equals($air) &&
					$this->isInterior($level, $x, $this->boundingBox->y0 - 1, $z, $boundingBox)) {
					$this->placeBlock($level, $planks, $x, $this->boundingBox->y0 - 1, $z, $boundingBox);
				}
			}
		}

		return true;
	}

	private function placeSupportPillar(ChunkManager $level, BoundingBox $boundingBox, int $x, int $y0, int $z, int $y1) : void {
		if (!$this->getBlock($level, $x, $y1 + 1, $z, $boundingBox)->equals(BlockState::AIR())) {
			$planks = new BlockState($this->getPlanksBlock()[0], $this->getPlanksBlock()[1]);
			$this->generateBox($level, $boundingBox, $x, $y0, $z, $x, $y1, $z, $planks, BlockState::AIR(), false);
		}
	}
}
