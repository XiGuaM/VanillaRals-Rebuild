<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld;

use pocketmine\block\Block;
use pocketmine\block\Leaves;
use pocketmine\block\TallGrass as TallGrassBlock;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\TerrainObject;
use pocketmine\utils\Random;

class TallGrass extends TerrainObject{

	private $grass_type;

	public function __construct(int $grass_type = null){
		$this->grass_type = $grass_type ?? TallGrassBlock::NORMAL;
	}

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		do{
			$this_block = $world->getBlockIdAt($source_x, $source_y, $source_z);
			--$source_y;
		}while(($this_block === Block::AIR || Block::get($this_block) instanceof Leaves) && $source_y > 0);
		++$source_y;
		$succeeded = false;
		$height = $world->getMaxY();
		for($i = 0; $i < 128; ++$i){
			$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$y = $source_y + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);

			$block_type = $world->getBlockIdAt($x, $y, $z);
			$block_type_below = $world->getBlockIdAt($x, $y - 1, $z);
			if($y < $height && $block_type === Block::AIR && ($block_type_below === Block::GRASS || $block_type_below === Block::DIRT)){
				$world->setBlockIdAt($x, $y, $z, Block::TALL_GRASS);
				$world->setBlockDataAt($x, $y, $z, $this->grass_type);
				$succeeded = true;
			}
		}
		return $succeeded;
	}
}
