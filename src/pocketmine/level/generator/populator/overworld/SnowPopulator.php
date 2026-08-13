<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeClimateManager;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;

class SnowPopulator implements Populator{

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$source_x = $chunk_x << Chunk::COORD_BIT_SIZE;
		$source_z = $chunk_z << Chunk::COORD_BIT_SIZE;

		$air = Block::AIR;
		$grass = Block::GRASS;
		$snow_layer = Block::SNOW_LAYER;

		$world_height = $world->getMaxY();

		for($x = 0; $x < 16; ++$x){
			for($z = 0; $z < 16; ++$z){
				$highest_y = $chunk->getHighestBlockAt($x, $z);
				if($highest_y > 0 && $highest_y < $world_height - 1){
					$y = $highest_y - 1;
					if(BiomeClimateManager::isSnowy($chunk->getBiomeId($x, $z), $source_x + $x, $y, $source_z + $z)){
						switch($chunk->getBlockId($x, $y, $z)){
							case Block::WATER:
							case Block::SNOW:
							case Block::ICE:
							case Block::PACKED_ICE:
							case Block::DANDELION:
							case Block::POPPY:
							case Block::RED_FLOWER:
							case Block::TALL_GRASS:
							case Block::DOUBLE_PLANT:
							case Block::SUGARCANE_BLOCK:
							case Block::LAVA:
								break;
							case Block::DIRT:
								$chunk->setBlockId($x, $y + 1, $z, $grass);
								if($chunk->getBlockId($x, $y + 2, $z) === $air){
									$chunk->setBlockId($x, $y + 2, $z, $snow_layer);
								}
								break;
							default:
								if($chunk->getBlockId($x, $y + 1, $z) === $air){
									$chunk->setBlockId($x, $y + 1, $z, $snow_layer);
								}
								break;
						}
					}
				}
			}
		}
	}
}
