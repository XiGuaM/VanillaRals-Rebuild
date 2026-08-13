<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\common;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\object\common\OreType;
use pocketmine\level\generator\object\common\OreTypeHolder;
use pocketmine\level\generator\object\common\OreVein;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;

class OrePopulator implements Populator{

	/** @var OreTypeHolder[] */
	private $ores = [];

	protected function addOre(OreType $type, int $value){
		$this->ores[] = new OreTypeHolder($type, $value);
	}

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$cx = $chunk_x << Chunk::COORD_BIT_SIZE;
		$cz = $chunk_z << Chunk::COORD_BIT_SIZE;

		foreach($this->ores as $ore_type_holder){
			for($n = 0; $n < $ore_type_holder->value; ++$n){
				$source_x = $cx + $random->nextBoundedInt(16);
				$source_z = $cz + $random->nextBoundedInt(16);
				$source_y = $ore_type_holder->type->getRandomHeight($random);
				(new OreVein($ore_type_holder->type))->generate($world, $random, $source_x, $source_y, $source_z);
			}
		}
	}
}
