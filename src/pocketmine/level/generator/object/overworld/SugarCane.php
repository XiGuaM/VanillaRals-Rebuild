<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld;

use pocketmine\block\Block;
use pocketmine\block\Water;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\TerrainObject;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

class SugarCane extends TerrainObject{

	const FACES = [Facing::NORTH, Facing::EAST, Facing::SOUTH, Facing::WEST];

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		if($world->getBlockIdAt($source_x, $source_y, $source_z) !== Block::AIR){
			return false;
		}

		$vec = new Vector3($source_x, $source_y - 1, $source_z);
		$adjacent_water = false;
		foreach(self::FACES as $face){
			// needs a directly adjacent water block
			$block_type_v = $vec->getSide($face);
			$block_type = $world->getBlockIdAt($block_type_v->x, $block_type_v->y, $block_type_v->z);
			if(Block::get($block_type) instanceof Water){
				$adjacent_water = true;
				break;
			}
		}
		if(!$adjacent_water){
			return false;
		}
		for($n = 0; $n <= $random->nextBoundedInt($random->nextBoundedInt(3) + 1) + 1; ++$n){
			$block_id = $world->getBlockIdAt($source_x, $source_y + $n - 1, $source_z);
			if($block_id === Block::SUGARCANE_BLOCK
				|| $block_id === Block::GRASS
				|| $block_id === Block::SAND
				|| $block_id === Block::DIRT
			){
				$cane_block = $world->getBlockIdAt($source_x, $source_y + $n, $source_z);
				if($cane_block !== Block::AIR && $world->getBlockIdAt($source_x, $source_y + $n + 1, $source_z) !== Block::AIR){
					return $n > 0;
				}

				$world->setBlockIdAt($source_x, $source_y + $n, $source_z, Block::SUGARCANE_BLOCK);
			}
		}
		return true;
	}
}
