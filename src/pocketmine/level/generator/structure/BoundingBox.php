<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure;

use pocketmine\math\Vector3;
use function max;
use function min;
use const PHP_INT_MAX;
use const PHP_INT_MIN;

class BoundingBox {
	/** @var int */
	public $x0, $y0, $z0, $x1, $y1, $z1;

	public function __construct(int $x0, int $y0, int $z0, int $x1, int $y1, int $z1) {
		$this->x0 = $x0;
		$this->y0 = $y0;
		$this->z0 = $z0;
		$this->x1 = $x1;
		$this->y1 = $y1;
		$this->z1 = $z1;
	}

	public function getMinChunkX() {
		return $this->x0 >> 4;
	}

	public function getMinChunkZ() {
		return $this->z0 >> 4;
	}

	public function getMaxChunkX() {
		return $this->x1 >> 4;
	}

	public function getMaxChunkZ() {
		return $this->z1 >> 4;
	}

	public static function getUnknownBox() : self {
		return new self(PHP_INT_MAX, PHP_INT_MAX, PHP_INT_MAX, PHP_INT_MIN, PHP_INT_MIN, PHP_INT_MIN);
	}

	public static function orientBox(int $x, int $y, int $z, int $xOffset, int $yOffset, int $zOffset, int $width, int $height, int $depth, int $orientation) : self {
		return match ($orientation) {
			// NORTH
			0 => new self(
				$x + $xOffset,
				$y + $yOffset,
				$z - $depth + 1 + $zOffset,
				$x + $width - 1 + $xOffset,
				$y + $height - 1 + $yOffset,
				$z + $zOffset
			),
			// SOUTH
			1 => new self(
				$x + $xOffset,
				$y + $yOffset,
				$z + $zOffset,
				$x + $width - 1 + $xOffset,
				$y + $height - 1 + $yOffset,
				$z + $depth - 1 + $zOffset
			),
			// WEST
			2 => new self(
				$x - $depth + 1 + $zOffset,
				$y + $yOffset,
				$z + $xOffset,
				$x + $zOffset,
				$y + $height - 1 + $yOffset,
				$z + $width - 1 + $xOffset
			),
			// EAST
			3 => new self(
				$x + $zOffset,
				$y + $yOffset,
				$z + $xOffset,
				$x + $depth - 1 + $zOffset,
				$y + $height - 1 + $yOffset,
				$z + $width - 1 + $xOffset
			),
			default => new self($x, $y, $z, $x + $width - 1, $y + $height - 1, $z + $depth - 1),
		};
	}

	public function isInside(Vector3 $vec) : bool {
		return $vec->x >= $this->x0 && $vec->x <= $this->x1 &&
			   $vec->y >= $this->y0 && $vec->y <= $this->y1 &&
			   $vec->z >= $this->z0 && $vec->z <= $this->z1;
	}

	public function intersects(self $box) : bool {
		return $box->x0 <= $this->x1 && $box->x1 >= $this->x0 &&
			   $box->y0 <= $this->y1 && $box->y1 >= $this->y0 &&
			   $box->z0 <= $this->z1 && $box->z1 >= $this->z0;
	}

	public function move(int $x, int $y, int $z) : void {
		$this->x0 += $x;
		$this->x1 += $x;
		$this->y0 += $y;
		$this->y1 += $y;
		$this->z0 += $z;
		$this->z1 += $z;
	}

	public function expand(self $box) : void {
		$this->x0 = min($this->x0, $box->x0);
		$this->y0 = min($this->y0, $box->y0);
		$this->z0 = min($this->z0, $box->z0);
		$this->x1 = max($this->x1, $box->x1);
		$this->y1 = max($this->y1, $box->y1);
		$this->z1 = max($this->z1, $box->z1);
	}

	public function getXSpan() : int {
		return $this->x1 - $this->x0 + 1;
	}

	public function getYSpan() : int {
		return $this->y1 - $this->y0 + 1;
	}

	public function getZSpan() : int {
		return $this->z1 - $this->z0 + 1;
	}
}
