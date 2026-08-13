<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\overworld;

use pocketmine\block\TallGrass as TallGrassBlock;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\level\generator\object\overworld\TallGrass;
use pocketmine\utils\Random;
use function abs;

class TallGrassDecorator extends Decorator{

	private $fern_density = 0.0;

	final public function setFernDensity(float $fern_density){
		$this->fern_density = $fern_density;
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$x = $random->nextBoundedInt(16);
		$z = $random->nextBoundedInt(16);
		$top_block = $chunk->getHighestBlockAt($x, $z);
		if($top_block <= 0){
			// Nothing to do if this column is empty
			return;
		}

		$source_y = $random->nextBoundedInt(abs($top_block << 1));

		// the grass species can change on each decoration pass
		(new TallGrass($this->fern_density > 0 && $random->nextFloat() < $this->fern_density ?
			TallGrassBlock::FERN :
			TallGrassBlock::NORMAL
		))->generate($world, $random, ($chunk_x << Chunk::COORD_BIT_SIZE) + $x, $source_y, ($chunk_z << Chunk::COORD_BIT_SIZE) + $z);
	}
}
