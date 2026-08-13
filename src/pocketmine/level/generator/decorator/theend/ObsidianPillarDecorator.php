<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\theend;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\level\generator\object\theend\ObsidianPillar;
use pocketmine\utils\Random;

class ObsidianPillarDecorator extends Decorator{

	public function __construct(private ObsidianPillar $pillar)
	{
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$x = $this->pillar->getCenterX();
		$z = $this->pillar->getCenterZ();

		if($x >> Chunk::COORD_BIT_SIZE !== $chunk_x || $z >> Chunk::COORD_BIT_SIZE !== $chunk_z){
			return;
		}

		$this->pillar->generate($world, $random, $x, 0, $z);
	}
}
