<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure;

use pocketmine\math\Vector3;
use function max;
use function min;

class StructureBoundingBox {
	public function __construct(private Vector3 $min, private Vector3 $max)
	{
	}

	public function getMin() : Vector3 {
		return $this->min;
	}

	public function getMax() : Vector3 {
		return $this->max;
	}

	public function getMinChunkX() : int {
		return $this->min->x >> 4;
	}

	public function getMinChunkZ() : int {
		return $this->min->z >> 4;
	}

	public function getMaxChunkX() : int {
		return $this->max->x >> 4;
	}

	public function getMaxChunkZ() : int {
		return $this->max->z >> 4;
	}

	public function isVectorInside(Vector3 $vec) : bool {
		return $vec->x >= $this->min->x && $vec->x <= $this->max->x &&
			   $vec->y >= $this->min->y && $vec->y <= $this->max->y &&
			   $vec->z >= $this->min->z && $vec->z <= $this->max->z;
	}

	public function intersectsWith(self $boundingBox) : bool {
		return $boundingBox->getMin()->x <= $this->max->x &&
			   $boundingBox->getMax()->x >= $this->min->x &&
			   $boundingBox->getMin()->y <= $this->max->y &&
			   $boundingBox->getMax()->y >= $this->min->y &&
			   $boundingBox->getMin()->z <= $this->max->z &&
			   $boundingBox->getMax()->z >= $this->min->z;
	}

	public function intersectsWithCoords(int $minX, int $minZ, int $maxX, int $maxZ) : bool {
		return $minX <= $this->max->x && $maxX >= $this->min->x &&
			   $minZ <= $this->max->z && $maxZ >= $this->min->z;
	}

	public function expandTo(self $boundingBox) : void {
		$this->min = new Vector3(
			min($this->min->x, $boundingBox->getMin()->x),
			min($this->min->y, $boundingBox->getMin()->y),
			min($this->min->z, $boundingBox->getMin()->z)
		);
		$this->max = new Vector3(
			max($this->max->x, $boundingBox->getMax()->x),
			max($this->max->y, $boundingBox->getMax()->y),
			max($this->max->z, $boundingBox->getMax()->z)
		);
	}

	public function offset(Vector3 $offset) : void {
		$this->min = $this->min->add($offset);
		$this->max = $this->max->add($offset);
	}
}
