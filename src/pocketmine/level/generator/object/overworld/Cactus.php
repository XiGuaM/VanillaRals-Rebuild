<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld;

use pocketmine\block\Block;
use pocketmine\block\Solid;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\TerrainObject;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

class Cactus extends TerrainObject{

	const FACES = [Facing::NORTH, Facing::EAST, Facing::SOUTH, Facing::WEST];

	/**
	 * Generates or extends a cactus, if there is space.
	 */
	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		if($world->getBlockIdAt($source_x, $source_y, $source_z) === Block::AIR){
			$height = $random->nextBoundedInt($random->nextBoundedInt(3) + 1) + 1;
			for($n = $source_y; $n < $source_y + $height; ++$n){
				$vec = new Vector3($source_x, $n, $source_z);
				$type_below = $world->getBlockIdAt($source_x, $n - 1, $source_z);
				if(($type_below === Block::SAND || $type_below === Block::CACTUS) && $world->getBlockIdAt($source_x, $n + 1, $source_z) === Block::AIR){
					foreach(self::FACES as $face){
						$face = $vec->getSide($face);
						if(Block::get($world->getBlockIdAt($face->x, $face->y, $face->z)) instanceof Solid){
							return $n > $source_y;
						}
					}

					$world->setBlockIdAt($source_x, $n, $source_z, Block::CACTUS);
				}
			}
		}
		return true;
	}
}
