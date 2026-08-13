<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function in_array;
use function max;

class VillageStraightRoad extends VillageRoad {
	private int $length;

	public function __construct(?VillageStart $start, int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($start, $genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
		$this->length = max($boundingBox->getXSpan(), $boundingBox->getZSpan());
	}

	public static function findPieceBox(VillageStart $start, array $pieces, Random $random, int $x, int $y, int $z, int $orientation) : ?BoundingBox {
		for ($i = 7 * $random->nextBoundedInt(3) + 14; $i >= 7; $i -= 7) {
			$boundingBox = BoundingBox::orientBox($x, $y, $z, 0, 0, 0, 3, 3, $i, $orientation);
			if (StructurePiece::findCollisionPiece($pieces, $boundingBox) === null) {
				return $boundingBox;
			}
		}
		return null;
	}

	public function getType() : string {
		return "ViSR";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		$success = false;

		for ($offset = $random->nextBoundedInt(5); $offset < $this->length - 8; $offset += 2 + $random->nextBoundedInt(5)) {
			$result = $this->generateChildLeft($piece, $pieces, $random, 0, $offset);
			if ($result !== null) {
				$offset += max($result->getBoundingBox()->getXSpan(), $result->getBoundingBox()->getZSpan());
				$success = true;
			}
		}

		for ($offset = $random->nextBoundedInt(5); $offset < $this->length - 8; $offset += 2 + $random->nextBoundedInt(5)) {
			$result = $this->generateChildRight($piece, $pieces, $random, 0, $offset);
			if ($result !== null) {
				$offset += max($result->getBoundingBox()->getXSpan(), $result->getBoundingBox()->getZSpan());
				$success = true;
			}
		}

		$orientation = $this->getOrientation();

		if ($success && $random->nextBoundedInt(3) > 0 && $orientation !== null) {
			match ($orientation) {
				1 => VillagePiecesHelper::generateAndAddRoadPiece($piece, $pieces, $random,
					$this->boundingBox->x0 - 1, $this->boundingBox->y0, $this->boundingBox->z1 - 2, 2, $this->getGenDepth()),
				2 => VillagePiecesHelper::generateAndAddRoadPiece($piece, $pieces, $random,
					$this->boundingBox->x0, $this->boundingBox->y0, $this->boundingBox->z0 - 1, 0, $this->getGenDepth()),
				3 => VillagePiecesHelper::generateAndAddRoadPiece($piece, $pieces, $random,
					$this->boundingBox->x1 - 2, $this->boundingBox->y0, $this->boundingBox->z0 - 1, 0, $this->getGenDepth()),
				default => VillagePiecesHelper::generateAndAddRoadPiece($piece, $pieces, $random,
					$this->boundingBox->x0 - 1, $this->boundingBox->y0, $this->boundingBox->z0, 2, $this->getGenDepth()),
			};
		}

		if ($success && $random->nextBoundedInt(3) > 0 && $orientation !== null) {
			match ($orientation) {
				1 => VillagePiecesHelper::generateAndAddRoadPiece($piece, $pieces, $random,
					$this->boundingBox->x1 + 1, $this->boundingBox->y0, $this->boundingBox->z1 - 2, 3, $this->getGenDepth()),
				2 => VillagePiecesHelper::generateAndAddRoadPiece($piece, $pieces, $random,
					$this->boundingBox->x0, $this->boundingBox->y0, $this->boundingBox->z1 + 1, 1, $this->getGenDepth()),
				3 => VillagePiecesHelper::generateAndAddRoadPiece($piece, $pieces, $random,
					$this->boundingBox->x1 - 2, $this->boundingBox->y0, $this->boundingBox->z1 + 1, 1, $this->getGenDepth()),
				default => VillagePiecesHelper::generateAndAddRoadPiece($piece, $pieces, $random,
					$this->boundingBox->x1 + 1, $this->boundingBox->y0, $this->boundingBox->z0, 3, $this->getGenDepth()),
			};
		}
	}

	protected function generateChildLeft(StructurePiece $piece, array &$pieces, Random $random, int $yOffset, int $horizontalOffset) : ?StructurePiece {
		$orientation = $this->getOrientation();
		if ($orientation !== null) {
			return match ($orientation) {
				2, 3 => VillagePiecesHelper::generatePieceFromSmallDoor($piece, $pieces, $random,
					$this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset, $this->boundingBox->z0 - 1, 0, $this->getGenDepth()),
				default => VillagePiecesHelper::generatePieceFromSmallDoor($piece, $pieces, $random,
					$this->boundingBox->x0 - 1, $this->boundingBox->y0 + $yOffset, $this->boundingBox->z0 + $horizontalOffset, 2, $this->getGenDepth()),
			};
		}
		return null;
	}

	protected function generateChildRight(StructurePiece $piece, array &$pieces, Random $random, int $yOffset, int $horizontalOffset) : ?StructurePiece {
		$orientation = $this->getOrientation();
		if ($orientation !== null) {
			return match ($orientation) {
				2, 3 => VillagePiecesHelper::generatePieceFromSmallDoor($piece, $pieces, $random,
					$this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset, $this->boundingBox->z1 + 1, 1, $this->getGenDepth()),
				default => VillagePiecesHelper::generatePieceFromSmallDoor($piece, $pieces, $random,
					$this->boundingBox->x1 + 1, $this->boundingBox->y0 + $yOffset, $this->boundingBox->z0 + $horizontalOffset, 3, $this->getGenDepth()),
			};
		}
		return null;
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		$path = $this->getSpecificBlock(new BlockState(BlockIds::GRASS_PATH, 0));
		$planks = $this->getSpecificBlock(new BlockState(BlockIds::PLANKS, 0));
		$gravel = $this->getSpecificBlock(new BlockState(BlockIds::GRAVEL, 0));
		$cobble = $this->getSpecificBlock(new BlockState(BlockIds::COBBLESTONE, 0));
		$air = BlockState::AIR();

		for ($x = $this->boundingBox->x0; $x <= $this->boundingBox->x1; $x++) {
			for ($z = $this->boundingBox->z0; $z <= $this->boundingBox->z1; $z++) {
				$vec = new Vector3($x, 64 + $this->yOffset, $z);

				if ($boundingBox->isInside($vec)) {
					$chunk = $level->getChunk($x >> 4, $z >> 4);
					if ($chunk === null) {
						$vec->y = 63 + $this->yOffset;
					} else {
						$cx = $x & 0xF;
						$cz = $z & 0xF;
						$y = $chunk->getHighestBlockAt($cx, $cz);
						$id = $chunk->getBlockId($cx, $y, $cz);
						$transparent = [BlockIds::AIR,
							BlockIds::TALL_GRASS, BlockIds::DANDELION, BlockIds::POPPY, BlockIds::SNOW_LAYER];

						while (in_array($id, $transparent, true) && $y > 1) {
							$y--;
							$id = $chunk->getBlockId($cx, $y, $cz);
						}
						$vec->y = $y;
					}

					while ($vec->y >= 1) {
						$block = $level->getBlockIdAt((int) $vec->x, (int) $vec->y, (int) $vec->z);

						if ($block === BlockIds::GRASS || $block === BlockIds::DIRT) {
							$level->setBlockIdAt((int) $vec->x, (int) $vec->y, (int) $vec->z, $path->getId());
							$level->setBlockDataAt((int) $vec->x, (int) $vec->y, (int) $vec->z, $path->getMeta());
							$above = $level->getBlockIdAt((int) $vec->x, (int) $vec->y + 1, (int) $vec->z);
							if (in_array($above, [BlockIds::TALL_GRASS, BlockIds::DANDELION, BlockIds::POPPY, BlockIds::SNOW_LAYER], true)) {
								$level->setBlockIdAt((int) $vec->x, (int) $vec->y + 1, (int) $vec->z, BlockIds::AIR);
								$level->setBlockDataAt((int) $vec->x, (int) $vec->y + 1, (int) $vec->z, 0);
							}
							break;
						}
						if ($block === BlockIds::WATER || $block === BlockIds::STILL_WATER ||
							$block === BlockIds::LAVA || $block === BlockIds::STILL_LAVA) {
							$level->setBlockIdAt((int) $vec->x, (int) $vec->y, (int) $vec->z, $planks->getId());
							$level->setBlockDataAt((int) $vec->x, (int) $vec->y, (int) $vec->z, $planks->getMeta());
							break;
						}
						if ($block === BlockIds::SAND || $block === BlockIds::SANDSTONE || $block === BlockIds::RED_SANDSTONE) {
							$level->setBlockIdAt((int) $vec->x, (int) $vec->y, (int) $vec->z, $gravel->getId());
							$level->setBlockIdAt((int) $vec->x, (int) $vec->y - 1, (int) $vec->z, $cobble->getId());
							$level->setBlockDataAt((int) $vec->x, (int) $vec->y, (int) $vec->z, $gravel->getMeta());
							$level->setBlockDataAt((int) $vec->x, (int) $vec->y - 1, (int) $vec->z, $cobble->getMeta());
							break;
						}

						$vec->y--;
					}
				}
			}
		}

		return true;
	}
}
