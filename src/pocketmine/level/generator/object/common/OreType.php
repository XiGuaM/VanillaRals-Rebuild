<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\common;

use pocketmine\block\Block;
use pocketmine\utils\Random;

class OreType{

	/** @var int */
	public $type;
	/** @var int */
	public $data;
	/** @var int */
	public $min_y;
	/** @var int */
	public $max_y;
	/** @var int */
	public $amount;
	/** @var int */
	public $target_type;

	/**
	 * Creates an ore type. If {@code min_y} and {@code max_y} are equal, then the height range is
	 * 0 to {@code min_y}*2, with greatest density around {@code min_y}. Otherwise, density is uniform
	 * over the height range.
	 *
	 * @param int $type        the block type
	 * @param int $data        the block damage
	 * @param int $min_y       the minimum height
	 * @param int $max_y       the maximum height
	 * @param int $amount      the size of a vein
	 * @param int $target_type the block this can replace
	 */
	public function __construct(int $type, int $data, int $min_y, int $max_y, int $amount, int $target_type = Block::STONE){
		$this->type = $type;
		$this->data = $data;
		$this->min_y = $min_y;
		$this->max_y = $max_y;
		$this->target_type = $target_type;
		$this->amount = $amount + 1;
	}

	/**
	 * Generates a random height at which a vein of this ore can spawn.
	 *
	 * @param Random $random the PRNG to use
	 * @return int a random height for this ore
	 */
	public function getRandomHeight(Random $random) : int{
		return $this->min_y === $this->max_y
			? $random->nextBoundedInt($this->min_y) + $random->nextBoundedInt($this->min_y)
			: $random->nextBoundedInt($this->max_y - $this->min_y) + $this->min_y;
	}
}
