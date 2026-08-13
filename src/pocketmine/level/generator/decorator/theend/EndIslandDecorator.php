<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\theend;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\level\generator\object\theend\EndIsland;
use pocketmine\level\generator\TheEndGenerator;
use pocketmine\utils\Random;

class EndIslandDecorator extends Decorator{

	public function __construct(private TheEndGenerator $generator)
	{
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		if($chunk_x * $chunk_x + $chunk_z * $chunk_z <= 4096){
			return;
		}

		if($this->generator->getIslandHeight($chunk_x, $chunk_z) < -20 && $random->nextBoundedInt(14) === 0){
			$x = $chunk_x << Chunk::COORD_BIT_SIZE;
			$z = $chunk_z << Chunk::COORD_BIT_SIZE;

			(new EndIsland())->generate($world, $random, $x, 0, $z);

			if($random->nextBoundedInt(4) === 0){
				(new EndIsland())->generate($world, $random, $x, 0, $z);
			}
		}
	}
}
