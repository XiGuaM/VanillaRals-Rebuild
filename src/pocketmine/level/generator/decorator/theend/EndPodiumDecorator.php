<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\theend;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\level\generator\object\theend\EndPodium;
use pocketmine\utils\Random;

class EndPodiumDecorator extends Decorator{

	// TODO：末影龙生成

	public function __construct(private bool $activated = true, private bool $spawnDragon = true)
	{
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		if($chunk_x !== 0 || $chunk_z !== 0){
			return;
		}

		$y = $chunk->getHighestBlockAt(0, 0);
		if($world->getBlockIdAt(0, $y, 0) !== Block::END_STONE){
			return;
		}

		(new EndPodium())->generate($world, $random, 0, $y, 0);
	}
}
