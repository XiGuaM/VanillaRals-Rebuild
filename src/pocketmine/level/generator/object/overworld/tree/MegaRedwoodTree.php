<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld\tree;

use pocketmine\block\Block;
use pocketmine\block\Leaves;
use pocketmine\block\Wood;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use function floor;

class MegaRedwoodTree extends MegaJungleTree{

	protected $leaves_height;

	public function __construct(Random $random){
		parent::__construct($random);
		$this->setHeight($random->nextBoundedInt(15) + $random->nextBoundedInt(3) + 13);
		$this->setType(Block::LOG, Block::LEAVES, Wood::SPRUCE, Leaves::SPRUCE);
		$this->setLeavesHeight($random->nextBoundedInt(5) + ($random->nextBoolean() ? 3 : 13));
	}

	protected function setLeavesHeight(int $leaves_height){
		$this->leaves_height = $leaves_height;
	}

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		if($this->cannotGenerateAt($source_x, $source_y, $source_z, $world)){
			return false;
		}

		// generates the leaves
		$previous_radius = 0;
		for($y = $source_y + $this->height - $this->leaves_height; $y <= $source_y + $this->height; ++$y){
			$n = $source_y + $this->height - $y;
			$radius = (int) floor((float) $n / $this->leaves_height * 3.5);
			if($radius === $previous_radius && $n > 0 && $y % 2 === 0){
				++$radius;
			}
			$this->generateLeaves($source_x, $y, $source_z, $radius, false, $world);
			$previous_radius = $radius;
		}

		// generates the trunk
		$this->generateTrunk($world, $source_x, $source_y, $source_z);

		// blocks below trunk are always dirt
		$this->generateDirtBelowTrunk($source_x, $source_y, $source_z);
		return true;
	}

	protected function generateDirtBelowTrunk(int $block_x, int $block_y, int $block_z){
		// mega redwood tree does not replaces blocks below (surely to preserves podzol)
	}
}
