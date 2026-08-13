<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure;

use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use function array_values;

abstract class StructureStart {
	/** @var ChunkManager */
	protected $level;
	/** @var StructurePiece[] */
	protected $pieces = [];
	/** @var Random */
	protected $random;
	/** @var BoundingBox */
	protected $boundingBox;

	public function __construct(ChunkManager $level, private int $chunkX, private int $chunkZ) {
		$this->level = $level;
		$this->random = new Random($level->getSeed());
		$this->random->setSeed(($this->chunkX * $this->random->nextInt()) ^ ($this->chunkZ * $this->random->nextInt()) ^ $level->getSeed());
		$this->boundingBox = BoundingBox::getUnknownBox();
	}

	abstract public function generatePieces(ChunkManager $level, int $chunkX, int $chunkZ) : void;

	public function getBoundingBox() : BoundingBox {
		return $this->boundingBox;
	}

	/**
	 * @return StructurePiece[]
	 */
	public function getPieces() : array {
		return $this->pieces;
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : void {
		foreach ($this->pieces as $key => $piece) {
			if ($piece->getBoundingBox()->intersects($boundingBox)) {
				if (!$piece->postProcess($level, $random, $boundingBox, $chunkX, $chunkZ)) {
					unset($this->pieces[$key]);
				}
			}
		}
		$this->pieces = array_values($this->pieces);
		$this->calculateBoundingBox();
	}

	protected function calculateBoundingBox() : void {
		$this->boundingBox = BoundingBox::getUnknownBox();
		foreach ($this->pieces as $piece) {
			$this->boundingBox->expand($piece->getBoundingBox());
		}
	}

	protected function moveBelowSeaLevel(int $max, Random $random, int $min) : void {
		$range = $max - $min;
		$y = $this->boundingBox->getYSpan() + 1;
		if ($y < $range) {
			$y += $random->nextBoundedInt($range - $y);
		}

		$offset = $y - $this->boundingBox->y1;
		$this->boundingBox->move(0, $offset, 0);

		foreach ($this->pieces as $piece) {
			$piece->move(0, $offset, 0);
		}
	}

	protected function moveInsideHeights(Random $random, int $min, int $max) : void {
		$range = $max - $min + 1 - $this->boundingBox->getYSpan();
		$y = $range > 1 ? $min + $random->nextBoundedInt($range) : $min;

		$offset = $y - $this->boundingBox->y0;
		$this->boundingBox->move(0, $offset, 0);

		foreach ($this->pieces as $piece) {
			$piece->move(0, $offset, 0);
		}
	}

	public function isValid() : bool {
		return !empty($this->pieces);
	}

	public function getChunkX() : int {
		return $this->chunkX;
	}

	public function getChunkZ() : int {
		return $this->chunkZ;
	}

	abstract public function getType() : string;
}
