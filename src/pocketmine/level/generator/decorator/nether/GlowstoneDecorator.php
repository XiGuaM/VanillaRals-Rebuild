<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\nether;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

class GlowstoneDecorator extends Decorator{

	private const SIDES = [Facing::EAST, Facing::WEST, Facing::DOWN, Facing::UP, Facing::SOUTH, Facing::NORTH];

	public function __construct(private bool $variable_amount = false)
	{
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$amount = $this->variable_amount ? 1 + $random->nextBoundedInt(1 + $random->nextBoundedInt(10)) : 10;

		$height = $world->getMaxY();
		$source_y_margin = 8 * ($height >> 7);

		for($i = 0; $i < $amount; ++$i){
			$source_x = ($chunk_x << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
			$source_z = ($chunk_z << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
			$source_y = 4 + $random->nextBoundedInt($height - $source_y_margin);

			$block = $world->getBlockIdAt($source_x, $source_y, $source_z);
			if(
				$block !== Block::AIR ||
				$world->getBlockIdAt($source_x, $source_y + 1, $source_z) !== Block::NETHERRACK
			){
				continue;
			}

			$world->setBlockIdAt($source_x, $source_y, $source_z, Block::GLOWSTONE);

			for($j = 0; $j < 1500; ++$j){
				$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
				$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
				$y = $source_y - $random->nextBoundedInt(12);
				$block = $world->getBlockIdAt($x, $y, $z);
				if($block !== Block::AIR){
					continue;
				}

				$glowstone_block_count = 0;
				$vector = new Vector3($x, $y, $z);
				foreach(self::SIDES as $face){
					$pos = $vector->getSide($face);
					if($world->getBlockIdAt($pos->x, $pos->y, $pos->z) === Block::GLOWSTONE){
						++$glowstone_block_count;
					}
				}

				if($glowstone_block_count === 1){
					$world->setBlockIdAt($x, $y, $z, Block::GLOWSTONE);
				}
			}
		}
	}
}
