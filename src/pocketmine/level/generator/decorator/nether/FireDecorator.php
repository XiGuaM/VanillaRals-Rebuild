<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\nether;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\utils\Random;

class FireDecorator extends Decorator{

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$amount = 1 + $random->nextBoundedInt(1 + $random->nextBoundedInt(10));

		$height = $world->getMaxY();
		$source_y_margin = 8 * ($height >> 7);

		for($j = 0; $j < $amount; ++$j){
			$source_x = ($chunk_x << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
			$source_z = ($chunk_z << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
			$source_y = 4 + $random->nextBoundedInt($source_y_margin);

			for($i = 0; $i < 64; ++$i){
				$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
				$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
				$y = $source_y + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);

				$block = $world->getBlockIdAt($x, $y, $z);
				$block_below = $world->getBlockIdAt($x, $y - 1, $z);
				if(
					$y < $height &&
					$block === Block::AIR &&
					$block_below === Block::NETHERRACK
				){
					$world->setBlockIdAt($x, $y, $z, Block::FIRE);
				}
			}
		}
	}
}
