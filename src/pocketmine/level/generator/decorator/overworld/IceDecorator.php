<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\overworld;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\level\generator\object\overworld\BlockPatch;
use pocketmine\level\generator\object\overworld\IceSpike;
use pocketmine\utils\Random;

class IceDecorator extends Decorator{

	/** @var int[] */
	private static $OVERRIDABLES;

	public static function init(){
		self::$OVERRIDABLES = [
			Block::DIRT,
			Block::GRASS,
			Block::SNOW,
			Block::ICE
		];
	}

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$source_x = $chunk_x << Chunk::COORD_BIT_SIZE;
		$source_z = $chunk_z << Chunk::COORD_BIT_SIZE;

		for($i = 0; $i < 3; ++$i){
			$x = $source_x + $random->nextBoundedInt(16);
			$z = $source_z + $random->nextBoundedInt(16);
			$y = $chunk->getHighestBlockAt($x & Chunk::COORD_MASK, $z & Chunk::COORD_MASK) - 1;
			while($y > 2 && $world->getBlockIdAt($x, $y, $z) === Block::AIR){
				--$y;
			}
			if($world->getBlockIdAt($x, $y, $z) === Block::SNOW){
				(new BlockPatch(Block::PACKED_ICE, 4, 1, ...self::$OVERRIDABLES))->generate($world, $random, $x, $y, $z);
			}
		}

		for($i = 0; $i < 2; ++$i){
			$x = $source_x + $random->nextBoundedInt(16);
			$z = $source_z + $random->nextBoundedInt(16);
			$y = $chunk->getHighestBlockAt($x & Chunk::COORD_MASK, $z & Chunk::COORD_MASK);
			while($y > 2 && $world->getBlockIdAt($x, $y, $z) === Block::AIR){
				--$y;
			}
			if($world->getBlockIdAt($x, $y, $z) === Block::SNOW){
				(new IceSpike())->generate($world, $random, $x, $y, $z);
			}
		}
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
	}
}

IceDecorator::init();
