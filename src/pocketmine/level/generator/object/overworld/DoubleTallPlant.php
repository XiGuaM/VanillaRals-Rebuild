<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\TerrainObject;
use pocketmine\utils\Random;

class DoubleTallPlant extends TerrainObject{

	public function __construct(private int $species, private int $data = 0)
	{
	}

	/**
	 * Generates up to 64 plants around the given point.
	 *
	 * @return bool true whether least one plant was successfully generated
	 */
	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		$placed = false;
		$height = $world->getMaxY();
		for($i = 0; $i < 64; ++$i){
			$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$y = $source_y + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);

			$block = $world->getBlockIdAt($x, $y, $z);
			$top_block = $world->getBlockIdAt($x, $y + 1, $z);
			if($y < $height && $block === Block::AIR && $top_block === Block::AIR && $world->getBlockIdAt($x, $y - 1, $z) === Block::GRASS){
				$world->setBlockIdAt($x, $y, $z, $this->species);
				$world->setBlockIdAt($x, $y + 1, $z, $this->species);
				$world->setBlockDataAt($x, $y, $z, $this->data);
				$world->setBlockDataAt($x, $y + 1, $z, $this->data ^ 0x08);
				$placed = true;
			}
		}

		return $placed;
	}
}
