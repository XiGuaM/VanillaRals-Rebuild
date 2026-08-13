<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\theend;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\level\generator\object\theend\ChorusPlant;
use pocketmine\level\generator\TheEndGenerator;
use pocketmine\utils\Random;

class ChorusPlantDecorator extends Decorator{

	public function __construct(private TheEndGenerator $generator)
	{
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		if($chunk_x * $chunk_x + $chunk_z * $chunk_z <= 4096){
			return;
		}

		if($this->generator->getIslandHeight($chunk_x, $chunk_z) > 40){
			for($i = 0; $i < $random->nextBoundedInt(5); ++$i){
				$x = ($chunk_x << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16) + 8;
				$z = ($chunk_z << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16) + 8;
				$y = $chunk->getHighestBlockAt($x, $z);

				if($y > 0 && $world->getBlockIdAt($x, $y, $z) === Block::AIR && $world->getBlockIdAt($x, $y - 1, $z) === Block::END_STONE){
					(new ChorusPlant())->generate($world, $random, $x, $y, $z, 8);
				}
			}
		}
	}
}
