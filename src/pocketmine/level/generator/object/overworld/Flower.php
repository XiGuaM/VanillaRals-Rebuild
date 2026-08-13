<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\TerrainObject;
use pocketmine\utils\Random;

class Flower extends TerrainObject{

	public function __construct(private int $block, private int $data = 0)
	{
	}

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		$succeeded = false;
		$height = $world->getMaxY();
		for($i = 0; $i < 64; ++$i){
			$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$y = $source_y + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);

			$block = $world->getBlockIdAt($x, $y, $z);
			if($y < $height && $block === Block::AIR && $world->getBlockIdAt($x, $y - 1, $z) === Block::GRASS){
				$world->setBlockIdAt($x, $y, $z, $this->block);
				$world->setBlockDataAt($x, $y, $z, $this->data);
				$succeeded = true;
			}
		}

		return $succeeded;
	}
}
