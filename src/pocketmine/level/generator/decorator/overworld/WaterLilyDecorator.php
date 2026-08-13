<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\overworld;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\level\Level;
use pocketmine\utils\Random;

class WaterLilyDecorator extends Decorator{

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$source_x = ($chunk_x << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
		$source_z = ($chunk_z << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
		$source_y = $random->nextBoundedInt($chunk->getHighestBlockAt($source_x & Chunk::COORD_MASK, $source_z & Chunk::COORD_MASK) << 1);
		while($world->getBlockIdAt($source_x, $source_y - 1, $source_z) === Block::AIR && $source_y > 0){
			--$source_y;
		}

		for($j = 0; $j < 10; ++$j){
			$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$y = $source_y + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);

			if(
				$y >= 0 && $y < Level::Y_MAX && $world->getBlockIdAt($x, $y, $z) === Block::AIR &&
				$world->getBlockIdAt($x, $y - 1, $z) == Block::STILL_WATER
			){
				$world->setBlockIdAt($x, $y, $z, Block::LILY_PAD);
			}
		}
	}
}
