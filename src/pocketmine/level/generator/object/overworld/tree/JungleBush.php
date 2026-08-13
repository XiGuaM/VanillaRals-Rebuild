<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld\tree;

use pocketmine\block\Block;
use pocketmine\block\Leaves;
use pocketmine\block\Solid;
use pocketmine\block\Wood;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use function abs;

class JungleBush extends GenericTree{

	/**
	 * Initializes this bush, preparing it to attempt to generate.
	 */
	public function __construct(Random $random){
		parent::__construct($random);
		$this->setType(Block::LOG, Block::LEAVES, Wood::JUNGLE, Leaves::JUNGLE);
	}

	public function canPlaceOn(int $id) : bool{
		return $id === Block::GRASS || $id === Block::DIRT;
	}

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		while((
			($block = $world->getBlockIdAt($source_x, $source_y, $source_z)) === Block::AIR ||
			Block::get($block) instanceof Leaves
		) && $source_y > 0){
			--$source_y;
		}

		// check only below block
		if(!$this->canPlaceOn($world->getBlockIdAt($source_x, $source_y - 1, $source_z))){
			return false;
		}

		// generates the trunk
		$adjust_y = $source_y;
		$world->setBlockIdAt($source_x, $adjust_y + 1, $source_z, $this->log);
		$world->setBlockDataAt($source_x, $adjust_y + 1, $source_z, $this->log_type);

		// generates the leaves
		for($y = $adjust_y + 1; $y <= $adjust_y + 3; ++$y){
			$radius = 3 - ($y - $adjust_y);

			for($x = $source_x - $radius; $x <= $source_x + $radius; ++$x){
				for($z = $source_z - $radius; $z <= $source_z + $radius; ++$z){
					if(
						!Block::get($world->getBlockIdAt($x, $y, $z)) instanceof Solid &&
						(
							abs($x - $source_x) !== $radius ||
							abs($z - $source_z) !== $radius ||
							$random->nextBoolean()
						)
					){
						$world->setBlockIdAt($x, $y, $z, $this->leaves);
						$world->setBlockDataAt($x, $y, $z, $this->leaves_type);
					}
				}
			}
		}

		return true;
	}
}
