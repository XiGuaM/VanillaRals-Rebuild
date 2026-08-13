<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\overworld;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\utils\Random;

class MushroomDecorator extends Decorator{

	private $fixed_height_range = false;
	private $density = 0.0;

	public function __construct(private int $type)
	{
	}

	public function setUseFixedHeightRange() : MushroomDecorator{
		$this->fixed_height_range = true;
		return $this;
	}

	public function setDensity(float $density) : MushroomDecorator{
		$this->density = $density;
		return $this;
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
/*		if($random->nextFloat() < $this->density){
			$source_x = ($chunk_x << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
			$source_z = ($chunk_z << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
			$source_y = $chunk->getHighestBlockAt($source_x & Chunk::COORD_MASK, $source_z & Chunk::COORD_MASK);
			$source_y = $this->fixed_height_range ? $source_y : $random->nextBoundedInt($source_y << 1);

			$height = $world->getMaxY();
			for($i = 0; $i < 64; ++$i){
				$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
				$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
				$y = $source_y + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);

				$block = $world->getBlockIdAt($x, $y, $z);
				$below_below = $world->getBlockIdAt($x, $y - 1, $z);
				if($y < $height && $block === Block::AIR){
					switch($below_below){
						case Block::MYCELIUM:
						case Block::PODZOL:
							$can_place_shroom = true;
							break;
						case Block::GRASS:
							$can_place_shroom = ($block->getLightLevel() < 13);
							break;
						case Block::DIRT:
								//$can_place_shroom = $block->getLightLevel() < 13;//当泥土为砂土时
								$can_place_shroom = false;
							break;
						default:
							$can_place_shroom = false;
					}
					if($can_place_shroom){
						$world->setBlockIdAt($x, $y, $z, $this->type->getId());
					}
				}
			}
		}*/
	}
}
