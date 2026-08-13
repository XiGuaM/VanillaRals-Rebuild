<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld\tree;

use pocketmine\block\Block;
use pocketmine\block\Leaves;
use pocketmine\block\Wood;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\Level;
use pocketmine\utils\Random;
use function abs;
use function array_key_exists;

class SwampTree extends CocoaTree{

	public function __construct(Random $random){
		parent::__construct($random);
		$this->setOverridables(
			Block::AIR,
			Block::LEAVES,
			Block::LEAVES2
		);
		$this->setHeight($random->nextBoundedInt(4) + 5);
		$this->setType(Block::LOG, Block::LEAVES, Wood::OAK, Leaves::OAK);
	}

	public function canPlaceOn(int $id) : bool{
		return $id === Block::GRASS || $id === Block::DIRT;
	}

	public function canPlace(int $base_x, int $base_y, int $base_z, ChunkManager $world) : bool{
		for($y = $base_y; $y <= $base_y + 1 + $this->height; ++$y){
			if($y < 0 || $y >= Level::Y_MAX){ // height out of range
				return false;
			}

			// Space requirement
			$radius = match(true){
				$y === $base_y => 0, // radius at source block y is 0 (only trunk)
				$y >= $base_y + 1 + $this->height - 2 => 3, // max radius starting at leaves bottom
				default => 1 // default radius if above first block
			};
			// check for block collision on horizontal slices
			for($x = $base_x - $radius; $x <= $base_x + $radius; ++$x){
				for($z = $base_z - $radius; $z <= $base_z + $radius; ++$z){
					// we can overlap some blocks around
					$type = $world->getBlockIdAt($x, $y, $z);
					if(array_key_exists($type, $this->overridables)){
						continue;
					}

					if($type === Block::WATER){
						if($y > $base_y){
							return false;
						}
					}else{
						return false;
					}
				}
			}
		}
		return true;
	}

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		/** @var Chunk $chunk */
		$chunk = $world->getChunk($source_x >> Chunk::COORD_BIT_SIZE, $source_z >> Chunk::COORD_BIT_SIZE);
		$chunk_block_x = $source_x & Chunk::COORD_MASK;
		$chunk_block_z = $source_z & Chunk::COORD_MASK;
		while($chunk->getBlockId($chunk_block_x, $source_y, $chunk_block_z) === Block::WATER){
			--$source_y;
		}

		++$source_y;
		if($this->cannotGenerateAt($source_x, $source_y, $source_z, $world)){
			return false;
		}

		// generate the leaves
		for($y = $source_y + $this->height - 3; $y <= $source_y + $this->height; ++$y){
			$n = $y - ($source_y + $this->height);
			$radius = (int) (2 - $n / 2);
			for($x = $source_x - $radius; $x <= $source_x + $radius; ++$x){
				for($z = $source_z - $radius; $z <= $source_z + $radius; ++$z){
					if(
						abs($x - $source_x) !== $radius ||
						abs($z - $source_z) !== $radius ||
						($random->nextBoolean() && $n !== 0)
					){
						$this->replaceIfAirOrLeaves($x, $y, $z, $this->leaves, $this->leaves_type, $world);
					}
				}
			}
		}

		$world_height = $world->getMaxY();
		// generate the trunk
		for($y = 0; $y < $this->height; ++$y){
			if($source_y + $y < $world_height){
				$material = $chunk->getBlockId($chunk_block_x, $source_y + $y, $chunk_block_z);
				if(
					$material === Block::AIR ||
					$material === Block::WATER ||
					Block::get($material) instanceof Leaves
				){
					$world->setBlockIdAt($source_x, $source_y + $y, $source_z, $this->log);
					$world->setBlockDataAt($source_x, $source_y + $y, $source_z, $this->log_type);
				}
			}
		}

		// add some vines on the leaves
		$this->addVinesOnLeaves($source_x, $source_y, $source_z, $world, $random);

		$world->setBlockIdAt($source_x, $source_y - 1, $source_z, Block::DIRT);
		return true;
	}
}
