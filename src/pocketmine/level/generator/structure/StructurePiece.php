<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function in_array;
use function max;
use function min;

abstract class StructurePiece {

	protected ?ChunkManager $level = null;
	protected ?BoundingBox $boundingBox = null;
	private ?int $orientation = null;
	private int $rotation = 0;

	public const ROTATION_NONE = 0;
	public const ROTATION_CLOCKWISE_90 = 1;
	public const ROTATION_CLOCKWISE_180 = 2;
	public const ROTATION_COUNTERCLOCKWISE_90 = 3;

	public function __construct(protected int $genDepth)
	{
	}

	public static function findCollisionPiece(array $pieces, BoundingBox $boundingBox) : ?self {
		foreach ($pieces as $piece) {
			if ($piece->getBoundingBox() !== null && $piece->getBoundingBox()->intersects($boundingBox)) {
				return $piece;
			}
		}
		return null;
	}

	public function addChildren(self $piece, array &$pieces, Random $random) : void {}

	abstract public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool;

	public function getBoundingBox() : ?BoundingBox {
		return $this->boundingBox;
	}

	public function getGenDepth() : int {
		return $this->genDepth;
	}

	protected function getWorldX(int $x, int $z) : int {
		if ($this->orientation === null || $this->boundingBox === null) {
			return $x;
		}
		return match ($this->orientation) {
			0, 1 => $this->boundingBox->x0 + $x,
			2 => $this->boundingBox->x1 - $z,
			3 => $this->boundingBox->x0 + $z,
			default => $x,
		};
	}

	protected function getWorldY(int $y) : int {
		if ($this->orientation === null || $this->boundingBox === null) {
			return $y;
		}
		return $y + $this->boundingBox->y0;
	}

	protected function getWorldZ(int $x, int $z) : int {
		if ($this->orientation === null || $this->boundingBox === null) {
			return $z;
		}
		return match ($this->orientation) {
			0 => $this->boundingBox->z1 - $z,
			1 => $this->boundingBox->z0 + $z,
			2, 3 => $this->boundingBox->z0 + $x,
			default => $z,
		};
	}

	protected function placeBlock(ChunkManager $level, BlockState $block, int $x, int $y, int $z, BoundingBox $boundingBox) : void {
		$vec = new Vector3($this->getWorldX($x, $z), $this->getWorldY($y), $this->getWorldZ($x, $z));
		if ($boundingBox->isInside($vec)) {
			$finalBlock = $block->transform($this->orientation);
			$level->setBlockIdAt((int) $vec->x, (int) $vec->y, (int) $vec->z, $finalBlock->getId());
			$level->setBlockDataAt((int) $vec->x, (int) $vec->y, (int) $vec->z, $finalBlock->getMeta());
		}
	}

	protected function getBlock(ChunkManager $level, int $x, int $y, int $z, BoundingBox $boundingBox) : BlockState {
		$vec = new Vector3($this->getWorldX($x, $z), $this->getWorldY($y), $this->getWorldZ($x, $z));
		if (!$boundingBox->isInside($vec)) {
			return BlockState::AIR();
		}
		return new BlockState($level->getBlockIdAt((int) $vec->x, (int) $vec->y, (int) $vec->z), $level->getBlockDataAt((int) $vec->x, (int) $vec->y, (int) $vec->z));
	}

	protected function generateDoor(ChunkManager $level, BoundingBox $boundingBox, Random $random, int $x, int $y, int $z, int $orientation, BlockState $door) : void {
		$this->placeBlock($level, new BlockState($door->getId(), $orientation), $x, $y, $z, $boundingBox);
		$this->placeBlock($level, new BlockState($door->getId(), 8), $x, $y + 1, $z, $boundingBox);
	}

	protected function isInterior(ChunkManager $level, int $x, int $y, int $z, BoundingBox $boundingBox) : bool {
		$worldX = $this->getWorldX($x, $z);
		$worldY = $this->getWorldY($y + 1);
		$worldZ = $this->getWorldZ($x, $z);
		$vec = new Vector3($worldX, $worldY, $worldZ);

		if (!$boundingBox->isInside($vec)) {
			return false;
		}

		$chunk = $level->getChunk($worldX >> 4, $worldZ >> 4);
		if ($chunk === null) {
			return false;
		}

		return $worldY < $chunk->getHighestBlockAt($worldX & 0xF, $worldZ & 0xF);
	}

	protected function edgesLiquid(ChunkManager $level, BoundingBox $boundingBox) : bool {
		if ($this->boundingBox === null) return false;

		$x0 = max($this->boundingBox->x0 - 1, $boundingBox->x0);
		$y0 = max($this->boundingBox->y0 - 1, $boundingBox->y0);
		$z0 = max($this->boundingBox->z0 - 1, $boundingBox->z0);
		$x1 = min($this->boundingBox->x1 + 1, $boundingBox->x1);
		$y1 = min($this->boundingBox->y1 + 1, $boundingBox->y1);
		$z1 = min($this->boundingBox->z1 + 1, $boundingBox->z1);

		$liquidIds = [BlockIds::WATER, BlockIds::STILL_WATER, BlockIds::LAVA, BlockIds::STILL_LAVA];

		for ($x = $x0; $x <= $x1; $x++) {
			for ($z = $z0; $z <= $z1; $z++) {
				if (in_array($level->getBlockIdAt($x, $y0, $z), $liquidIds, true) ||
					in_array($level->getBlockIdAt($x, $y1, $z), $liquidIds, true)) {
					return true;
				}
			}
		}

		for ($x = $x0; $x <= $x1; $x++) {
			for ($y = $y0; $y <= $y1; $y++) {
				if (in_array($level->getBlockIdAt($x, $y, $z0), $liquidIds, true) ||
					in_array($level->getBlockIdAt($x, $y, $z1), $liquidIds, true)) {
					return true;
				}
			}
		}

		for ($z = $z0; $z <= $z1; $z++) {
			for ($y = $y0; $y <= $y1; $y++) {
				if (in_array($level->getBlockIdAt($x0, $y, $z), $liquidIds, true) ||
					in_array($level->getBlockIdAt($x1, $y, $z), $liquidIds, true)) {
					return true;
				}
			}
		}

		return false;
	}

	protected function generateBox(ChunkManager $level, BoundingBox $boundingBox, int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, BlockState $outsideBlock, BlockState $insideBlock, bool $skipAir) : void {
		for ($y = $y1; $y <= $y2; $y++) {
			for ($x = $x1; $x <= $x2; $x++) {
				for ($z = $z1; $z <= $z2; $z++) {
					if (!$skipAir || !$this->getBlock($level, $x, $y, $z, $boundingBox)->equals(BlockState::AIR())) {
						if ($y != $y1 && $y != $y2 && $x != $x1 && $x != $x2 && $z != $z1 && $z != $z2) {
							$this->placeBlock($level, $insideBlock, $x, $y, $z, $boundingBox);
						} else {
							$this->placeBlock($level, $outsideBlock, $x, $y, $z, $boundingBox);
						}
					}
				}
			}
		}
	}

	protected function generateBoxWithSelector(ChunkManager $level, BoundingBox $boundingBox, int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, bool $skipAir, Random $random, BlockSelector $selector) : void {
		for ($y = $y1; $y <= $y2; $y++) {
			for ($x = $x1; $x <= $x2; $x++) {
				for ($z = $z1; $z <= $z2; $z++) {
					if (!$skipAir || !$this->getBlock($level, $x, $y, $z, $boundingBox)->equals(BlockState::AIR())) {
						$isOuter = ($y == $y1 || $y == $y2 || $x == $x1 || $x == $x2 || $z == $z1 || $z == $z2);
						$selector->next($random, $x, $y, $z, $isOuter);
						$this->placeBlock($level, $selector->getNext(), $x, $y, $z, $boundingBox);
					}
				}
			}
		}
	}

	protected function generateMaybeBox(ChunkManager $level, BoundingBox $boundingBox, Random $random, int $prob, int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, BlockState $outsideBlock, BlockState $insideBlock, bool $skipAir, bool $checkInterior) : void {
		for ($y = $y1; $y <= $y2; $y++) {
			for ($x = $x1; $x <= $x2; $x++) {
				for ($z = $z1; $z <= $z2; $z++) {
					if ($random->nextBoundedInt(100) <= $prob &&
						(!$skipAir || !$this->getBlock($level, $x, $y, $z, $boundingBox)->equals(BlockState::AIR())) &&
						(!$checkInterior || $this->isInterior($level, $x, $y, $z, $boundingBox))) {
						if ($y != $y1 && $y != $y2 && $x != $x1 && $x != $x2 && $z != $z1 && $z != $z2) {
							$this->placeBlock($level, $insideBlock, $x, $y, $z, $boundingBox);
						} else {
							$this->placeBlock($level, $outsideBlock, $x, $y, $z, $boundingBox);
						}
					}
				}
			}
		}
	}

	protected function maybeGenerateBlock(ChunkManager $level, BoundingBox $boundingBox, Random $random, int $prob, int $x, int $y, int $z, BlockState $block) : void {
		if ($random->nextBoundedInt(100) < $prob) {
			$this->placeBlock($level, $block, $x, $y, $z, $boundingBox);
		}
	}

	protected function generateUpperHalfSphere(ChunkManager $level, BoundingBox $boundingBox, int $x1, int $y1, int $z1, int $x2, int $y2, int $z2, BlockState $block, bool $skipAir) : void {
		$xLen = $x2 - $x1 + 1;
		$yLen = $y2 - $y1 + 1;
		$zLen = $z2 - $z1 + 1;
		$xHalf = $x1 + $xLen / 2;
		$zHalf = $z1 + $zLen / 2;

		for ($y = $y1; $y <= $y2; $y++) {
			$dy = ($y - $y1) / $yLen;
			for ($x = $x1; $x <= $x2; $x++) {
				$dx = ($x - $xHalf) / ($xLen * 0.5);
				for ($z = $z1; $z <= $z2; $z++) {
					$dz = ($z - $zHalf) / ($zLen * 0.5);
					if (!$skipAir || !$this->getBlock($level, $x, $y, $z, $boundingBox)->equals(BlockState::AIR())) {
						$d = $dx * $dx + $dy * $dy + $dz * $dz;
						if ($d <= 1.05) {
							$this->placeBlock($level, $block, $x, $y, $z, $boundingBox);
						}
					}
				}
			}
		}
	}

	protected function fillAirColumnUp(ChunkManager $level, int $x, int $y, int $z, BoundingBox $boundingBox) : void {
		$vec = new Vector3($this->getWorldX($x, $z), $this->getWorldY($y), $this->getWorldZ($x, $z));
		if ($boundingBox->isInside($vec)) {
			while ($level->getBlockIdAt((int) $vec->x, (int) $vec->y, (int) $vec->z) !== BlockIds::AIR && $vec->y < 255) {
				$level->setBlockIdAt((int) $vec->x, (int) $vec->y, (int) $vec->z, BlockIds::AIR);
				$vec = $vec->add(0, 1, 0);
			}
		}
	}

	protected function fillColumnDown(ChunkManager $level, BlockState $block, int $x, int $y, int $z, BoundingBox $boundingBox) : void {
		$worldX = $this->getWorldX($x, $z);
		$worldY = $this->getWorldY($y);
		$worldZ = $this->getWorldZ($x, $z);

		if ($boundingBox->isInside(new Vector3($worldX, $worldY, $worldZ))) {
			$chunk = $level->getChunk($worldX >> 4, $worldZ >> 4);
			if ($chunk === null) return;

			$cx = $worldX & 0xF;
			$cz = $worldZ & 0xF;
			$blockId = $chunk->getBlockId($cx, $worldY, $cz);
			$airWaterLava = [BlockIds::AIR, BlockIds::WATER, BlockIds::STILL_WATER, BlockIds::LAVA, BlockIds::STILL_LAVA];

			while (in_array($blockId, $airWaterLava, true) && $worldY > 1) {
				$chunk->setBlock($cx, $worldY, $cz, $block->getId(), $block->getMeta());
				$worldY--;
				$blockId = $chunk->getBlockId($cx, $worldY, $cz);
			}
		}
	}

	public function move(int $x, int $y, int $z) : void {
		if ($this->boundingBox !== null) {
			$this->boundingBox->move($x, $y, $z);
		}
	}

	public function getOrientation() : ?int {
		return $this->orientation;
	}

	public function setOrientation(?int $orientation) : void {
		$this->orientation = $orientation;
		if ($orientation === null) {
			$this->rotation = self::ROTATION_NONE;
		} else {
			$this->rotation = match ($orientation) {
				1 => self::ROTATION_CLOCKWISE_180,
				2 => self::ROTATION_COUNTERCLOCKWISE_90,
				3 => self::ROTATION_CLOCKWISE_90,
				default => self::ROTATION_NONE,
			};
		}
	}

	public function getRotation() : int {
		return $this->rotation;
	}

	abstract public function getType() : string;
}
