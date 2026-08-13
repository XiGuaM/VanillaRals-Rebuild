<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\overworld;

use pocketmine\block\Block;
use pocketmine\block\Leaves;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\utils\Random;

class DeadBushDecorator extends Decorator{

	const SOIL_TYPES = [Block::SAND, Block::DIRT, Block::HARDENED_CLAY, Block::STAINED_CLAY];

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$source_x = ($chunk_x << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
		$source_z = ($chunk_z << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
		$source_y = $random->nextBoundedInt($chunk->getHighestBlockAt($source_x & Chunk::COORD_MASK, $source_z & Chunk::COORD_MASK) << 1);
		while($source_y > 0
			&& ($world->getBlockIdAt($source_x, $source_y, $source_z) === Block::AIR
				|| Block::get($world->getBlockIdAt($source_x, $source_y, $source_z)) instanceof Leaves)){
			--$source_y;
		}

		for($i = 0; $i < 4; ++$i){
			$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$y = $source_y + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);

			if($world->getBlockIdAt($x, $y, $z) === Block::AIR){
				$block_below = $world->getBlockIdAt($x, $y - 1, $z);
				foreach(self::SOIL_TYPES as $soil){
					if($soil === $block_below){
						$world->setBlockIdAt($x, $y, $z, Block::DEAD_BUSH);
						break;
					}
				}
			}
		}
	}
}
