<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\structure;

use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\populator\common\ScatteredStructurePopulator;
use pocketmine\level\generator\structure\overworld\DesertPyramid;
use pocketmine\level\generator\structure\ScatteredStructurePiece;
use pocketmine\utils\Random;
use function in_array;

class DesertPyramidPopulator extends ScatteredStructurePopulator {

	protected function canGenerate(int $chunkX, int $chunkZ, Random $random, Chunk $chunk) : bool {
		$biome = $chunk->getBiomeId(7, 7);
		$validBiomes = [
			BiomeIds::DESERT,
			BiomeIds::BEACH,
			BiomeIds::DESERT_HILLS,
			BiomeIds::DESERT_MUTATED
		];

		return in_array($biome, $validBiomes, true) && parent::canGenerate($chunkX, $chunkZ, $random, $chunk);
	}

	protected function getPiece(int $chunkX, int $chunkZ) : ScatteredStructurePiece {
		return new DesertPyramid($this->getStart($chunkX, $chunkZ));
	}
}
