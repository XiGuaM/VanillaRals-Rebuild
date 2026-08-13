<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\theend;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\level\generator\object\theend\EndGateway;
use pocketmine\level\generator\TheEndGenerator;
use pocketmine\utils\Random;

class EndGatewayDecorator extends Decorator{

	public function __construct(private TheEndGenerator $generator)
	{
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		if($chunk_x * $chunk_x + $chunk_z * $chunk_z <= 4096){
			return;
		}

		if($this->generator->getIslandHeight($chunk_x, $chunk_z) > 40 && $random->nextBoundedInt(700) === 0){
			$baseX = ($chunk_x << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16) + 8;
			$baseZ = ($chunk_z << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16) + 8;
			$baseY = $chunk->getHighestBlockAt($baseX, $baseZ) + 3 + $random->nextBoundedInt(7);

			if($baseY > 1 && $baseY < 254){
				(new EndGateway())->generate($world, $random, $baseX, $baseY, $baseZ);
			}
		}
	}
}
