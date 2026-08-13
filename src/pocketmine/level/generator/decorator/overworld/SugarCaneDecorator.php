<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\overworld;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\level\generator\object\overworld\SugarCane;
use pocketmine\utils\Random;

class SugarCaneDecorator extends Decorator{

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$source_x = ($chunk_x << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
		$source_z = ($chunk_z << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
		$max_y = $chunk->getHighestBlockAt($source_x & Chunk::COORD_MASK, $source_z & Chunk::COORD_MASK);
		if($max_y <= 0){
			return;
		}
		$source_y = $random->nextBoundedInt($max_y << 1);
		for($j = 0; $j < 20; ++$j){
			$x = $source_x + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);
			$z = $source_z + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);
			(new SugarCane())->generate($world, $random, $x, $source_y, $z);
		}
	}
}
