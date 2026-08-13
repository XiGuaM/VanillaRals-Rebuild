<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\mineshaft;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

class MineshaftCorridor extends MineshaftPiece {
	private bool $hasRails;
	private bool $spiderCorridor;
	private int $numSections;
	private bool $hasPlacedSpider = false;

	public const TORCH_N = [BlockIds::TORCH, 3];
	public const TORCH_S = [BlockIds::TORCH, 4];
	public const RAIL_NS = [BlockIds::RAIL, 0];
	public const RAIL_EW = [BlockIds::RAIL, 1];
	public const COBWEB = [BlockIds::COBWEB, 0];
	public const SPAWNER = [BlockIds::MONSTER_SPAWNER, 0];

	public function __construct(int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation, int $type) {
		parent::__construct($genDepth, $type);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
		$this->hasRails = $random->nextBoundedInt(3) === 0;
		$this->spiderCorridor = !$this->hasRails && $random->nextBoundedInt(23) === 0;

		if ($orientation === 0 || $orientation === 1) {
			$this->numSections = (int) ($boundingBox->getZSpan() / 5);
		} else {
			$this->numSections = (int) ($boundingBox->getXSpan() / 5);
		}
	}

	public static function findCorridorSize(array $pieces, Random $random, int $x, int $y, int $z, int $orientation) : ?BoundingBox {
		$boundingBox = new BoundingBox($x, $y, $z, $x, $y + 2, $z);
		$count = $random->nextBoundedInt(3) + 2;

		for (; $count > 0; $count--) {
			$i = $count * 5;

			switch ($orientation) {
				case 1:
					$boundingBox->x1 = $x + 2;
					$boundingBox->z1 = $z + $i - 1;
					break;
				case 2:
					$boundingBox->x0 = $x - ($i - 1);
					$boundingBox->z1 = $z + 2;
					break;
				case 3:
					$boundingBox->x1 = $x + $i - 1;
					$boundingBox->z1 = $z + 2;
					break;
				default:
					$boundingBox->x1 = $x + 2;
					$boundingBox->z0 = $z - ($i - 1);
			}

			if (StructurePiece::findCollisionPiece($pieces, $boundingBox) === null) {
				break;
			}
		}

		return $count > 0 ? $boundingBox : null;
	}

	public function getType() : string {
		return "MSCorridor";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$genDepth = $this->getGenDepth();
		$target = $random->nextBoundedInt(4);
		$orientation = $this->getOrientation();

		if ($orientation !== null) {
			switch ($orientation) {
				case 1:
					if ($target <= 1) {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x0, $this->boundingBox->y0 - 1 + $random->nextBoundedInt(3),
							$this->boundingBox->z1 + 1, $orientation, $genDepth, $this->type);
					} elseif ($target == 2) {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x0 - 1, $this->boundingBox->y0 - 1 + $random->nextBoundedInt(3),
							$this->boundingBox->z1 - 3, 2, $genDepth, $this->type);
					} else {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x1 + 1, $this->boundingBox->y0 - 1 + $random->nextBoundedInt(3),
							$this->boundingBox->z1 - 3, 3, $genDepth, $this->type);
					}
					break;
				case 2:
					if ($target <= 1) {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x0 - 1, $this->boundingBox->y0 - 1 + $random->nextBoundedInt(3),
							$this->boundingBox->z0, $orientation, $genDepth, $this->type);
					} elseif ($target == 2) {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x0, $this->boundingBox->y0 - 1 + $random->nextBoundedInt(3),
							$this->boundingBox->z0 - 1, 0, $genDepth, $this->type);
					} else {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x0, $this->boundingBox->y0 - 1 + $random->nextBoundedInt(3),
							$this->boundingBox->z1 + 1, 1, $genDepth, $this->type);
					}
					break;
				case 3:
					if ($target <= 1) {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x1 + 1, $this->boundingBox->y0 - 1 + $random->nextBoundedInt(3),
							$this->boundingBox->z0, $orientation, $genDepth, $this->type);
					} elseif ($target == 2) {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x1 - 3, $this->boundingBox->y0 - 1 + $random->nextBoundedInt(3),
							$this->boundingBox->z0 - 1, 0, $genDepth, $this->type);
					} else {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x1 - 3, $this->boundingBox->y0 - 1 + $random->nextBoundedInt(3),
							$this->boundingBox->z1 + 1, 1, $genDepth, $this->type);
					}
					break;
				default:
					if ($target <= 1) {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x0, $this->boundingBox->y0 - 1 + $random->nextBoundedInt(3),
							$this->boundingBox->z0 - 1, $orientation, $genDepth, $this->type);
					} elseif ($target == 2) {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x0 - 1, $this->boundingBox->y0 - 1 + $random->nextBoundedInt(3),
							$this->boundingBox->z0, 2, $genDepth, $this->type);
					} else {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x1 + 1, $this->boundingBox->y0 - 1 + $random->nextBoundedInt(3),
							$this->boundingBox->z0, 3, $genDepth, $this->type);
					}
			}
		}

		if ($genDepth < 8) {
			if ($orientation !== 0 && $orientation !== 1) {
				for ($x = $this->boundingBox->x0 + 3; $x + 3 <= $this->boundingBox->x1; $x += 5) {
					$type = $random->nextBoundedInt(5);
					if ($type == 0) {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$x, $this->boundingBox->y0, $this->boundingBox->z0 - 1, 0, $genDepth + 1, $this->type);
					} elseif ($type == 1) {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$x, $this->boundingBox->y0, $this->boundingBox->z1 + 1, 1, $genDepth + 1, $this->type);
					}
				}
			} else {
				for ($z = $this->boundingBox->z0 + 3; $z + 3 <= $this->boundingBox->z1; $z += 5) {
					$type = $random->nextBoundedInt(5);
					if ($type == 0) {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x0 - 1, $this->boundingBox->y0, $z, 2, $genDepth + 1, $this->type);
					} elseif ($type == 1) {
						MineshaftPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
							$this->boundingBox->x1 + 1, $this->boundingBox->y0, $z, 3, $genDepth + 1, $this->type);
					}
				}
			}
		}
	}

	private function createChest(ChunkManager $level, BoundingBox $boundingBox, Random $random, int $x, int $y, int $z) : void {
		$vec = new Vector3(
			$this->getWorldX($x, $z),
			$this->getWorldY($y),
			$this->getWorldZ($x, $z)
		);

		if ($boundingBox->isInside($vec) &&
			$level->getBlockIdAt((int) $vec->x, (int) $vec->y, (int) $vec->z) === BlockIds::AIR &&
			$level->getBlockIdAt((int) $vec->x, (int) $vec->y - 1, (int) $vec->z) !== BlockIds::AIR) {

			$rail = $random->nextBoolean() ? self::RAIL_NS : self::RAIL_EW;
			$this->placeBlock($level, new BlockState($rail[0], $rail[1]), $x, $y, $z, $boundingBox);
		}
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		if ($this->edgesLiquid($level, $boundingBox)) {
			return false;
		}

		$z1 = $this->numSections * 5 - 1;
		$air = BlockState::AIR();

		$this->generateBox($level, $boundingBox, 0, 0, 0, 2, 1, $z1, $air, $air, false);
		$this->generateMaybeBox($level, $boundingBox, $random, 50, 0, 2, 0, 2, 2, $z1, $air, $air, false, false);

		if ($this->spiderCorridor) {
			$cobweb = new BlockState(self::COBWEB[0], self::COBWEB[1]);
			$this->generateMaybeBox($level, $boundingBox, $random, 60, 0, 0, 0, 2, 1, $z1, $cobweb, $air, false, true);
		}

		$planks = new BlockState($this->getPlanksBlock()[0], $this->getPlanksBlock()[1]);

		for ($i = 0; $i < $this->numSections; $i++) {
			$z = 2 + $i * 5;

			$this->placeSupport($level, $boundingBox, 0, 0, $z, 2, 2, $random);
			$this->placeCobWeb($level, $boundingBox, $random, 10, 0, 2, $z - 1);
			$this->placeCobWeb($level, $boundingBox, $random, 10, 2, 2, $z - 1);
			$this->placeCobWeb($level, $boundingBox, $random, 10, 0, 2, $z + 1);
			$this->placeCobWeb($level, $boundingBox, $random, 10, 2, 2, $z + 1);
			$this->placeCobWeb($level, $boundingBox, $random, 5, 0, 2, $z - 2);
			$this->placeCobWeb($level, $boundingBox, $random, 5, 2, 2, $z - 2);
			$this->placeCobWeb($level, $boundingBox, $random, 5, 0, 2, $z + 2);
			$this->placeCobWeb($level, $boundingBox, $random, 5, 2, 2, $z + 2);

			if ($random->nextBoundedInt(100) === 0) {
				$this->createChest($level, $boundingBox, $random, 2, 0, $z - 1);
			}
			if ($random->nextBoundedInt(100) === 0) {
				$this->createChest($level, $boundingBox, $random, 0, 0, $z + 1);
			}

			if ($this->spiderCorridor && !$this->hasPlacedSpider) {
				$pz = $z - 1 + $random->nextBoundedInt(3);
				$worldX = $this->getWorldX(1, $pz);
				$worldZ = $this->getWorldZ(1, $pz);
				$vec = new Vector3($worldX, $this->getWorldY(0), $worldZ);

				if ($boundingBox->isInside($vec) && $this->isInterior($level, 1, 0, $pz, $boundingBox)) {
					$this->hasPlacedSpider = true;
					$level->setBlockIdAt((int) $vec->x, (int) $vec->y, (int) $vec->z, self::SPAWNER[0]);
					$level->setBlockDataAt((int) $vec->x, (int) $vec->y, (int) $vec->z, self::SPAWNER[1]);
				}
			}
		}

		for ($x = 0; $x <= 2; $x++) {
			for ($z = 0; $z <= $z1; $z++) {
				$block = $this->getBlock($level, $x, -1, $z, $boundingBox);
				if ($block->equals($air) && $this->isInterior($level, $x, -1, $z, $boundingBox)) {
					$this->placeBlock($level, $planks, $x, -1, $z, $boundingBox);
				}
			}
		}

		if ($this->hasRails) {
			$railNs = new BlockState(self::RAIL_NS[0], self::RAIL_NS[1]);
			for ($z = 0; $z <= $z1; $z++) {
				$block = $this->getBlock($level, 1, -1, $z, $boundingBox);
				$id = $level->getBlockIdAt($this->getWorldX(1, $z), $this->getWorldY(-1), $this->getWorldZ(1, $z));
				if (!$block->equals($air) && $id !== BlockIds::AIR && $id !== 0) {
					$this->maybeGenerateBlock($level, $boundingBox, $random,
						$this->isInterior($level, 1, 0, $z, $boundingBox) ? 70 : 90,
						1, 0, $z, $railNs);
				}
			}
		}

		return true;
	}

	private function placeSupport(ChunkManager $level, BoundingBox $boundingBox, int $x0, int $y0, int $z, int $y1, int $x1, Random $random) : void {
		if ($this->isSupportingBox($level, $boundingBox, $x0, $x1, $y1, $z)) {
			$fence = new BlockState($this->getFenceBlock()[0], $this->getFenceBlock()[1]);
			$planks = new BlockState($this->getPlanksBlock()[0], $this->getPlanksBlock()[1]);

			$this->generateBox($level, $boundingBox, $x0, $y0, $z, $x0, $y1 - 1, $z, $fence, BlockState::AIR(), false);
			$this->generateBox($level, $boundingBox, $x1, $y0, $z, $x1, $y1 - 1, $z, $fence, BlockState::AIR(), false);

			if ($random->nextBoundedInt(4) === 0) {
				$this->generateBox($level, $boundingBox, $x0, $y1, $z, $x0, $y1, $z, $planks, BlockState::AIR(), false);
				$this->generateBox($level, $boundingBox, $x1, $y1, $z, $x1, $y1, $z, $planks, BlockState::AIR(), false);
			} else {
				$this->generateBox($level, $boundingBox, $x0, $y1, $z, $x1, $y1, $z, $planks, BlockState::AIR(), false);
				$torchS = new BlockState(self::TORCH_S[0], self::TORCH_S[1]);
				$torchN = new BlockState(self::TORCH_N[0], self::TORCH_N[1]);
				$this->maybeGenerateBlock($level, $boundingBox, $random, 5, $x0 + 1, $y1, $z - 1, $torchS);
				$this->maybeGenerateBlock($level, $boundingBox, $random, 5, $x0 + 1, $y1, $z + 1, $torchN);
			}
		}
	}

	private function placeCobWeb(ChunkManager $level, BoundingBox $boundingBox, Random $random, int $probability, int $x, int $y, int $z) : void {
		if ($this->isInterior($level, $x, $y, $z, $boundingBox)) {
			$cobweb = new BlockState(self::COBWEB[0], self::COBWEB[1]);
			$this->maybeGenerateBlock($level, $boundingBox, $random, $probability, $x, $y, $z, $cobweb);
		}
	}
}
