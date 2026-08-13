<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\nether;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\utils\Random;
use function array_key_exists;

class MushroomDecorator extends Decorator{

	/** @var array<Block::*, Block::*> */
	private static $MATERIALS;

	public static function init() {
		self::$MATERIALS = [];
		foreach([Block::NETHERRACK, Block::NETHER_QUARTZ_ORE, Block::SOUL_SAND, Block::GRAVEL] as $block_id){
			self::$MATERIALS[$block_id] = $block_id;
		}
	}

	public function __construct(private int $type)
	{
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$height = $world->getMaxY();

		$source_x = ($chunk_x << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
		$source_z = ($chunk_z << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
		$source_y = $random->nextBoundedInt($height);

		for($i = 0; $i < 64; ++$i){
			$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$y = $source_y + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);

			$block = $world->getBlockIdAt($x, $y, $z);
			$block_below = $world->getBlockIdAt($x, $y - 1, $z);
			if(
				$y < $height &&
				$block === Block::AIR &&
				array_key_exists($block_below, self::$MATERIALS)
			){
				$world->setBlockIdAt($x, $y, $z, $this->type);
			}
		}
	}
}

MushroomDecorator::init();
