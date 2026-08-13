<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\structure;

use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\populator\common\ScatteredStructurePopulator;
use pocketmine\level\generator\structure\overworld\JungleTemple;
use pocketmine\level\generator\structure\ScatteredStructurePiece;
use pocketmine\utils\Random;
use function in_array;

class JungleTemplePopulator extends ScatteredStructurePopulator {

	protected function canGenerate(int $chunkX, int $chunkZ, Random $random, Chunk $chunk) : bool {
		$biome = $chunk->getBiomeId(7, 7);
		$validBiomes = [
			BiomeIds::JUNGLE,
			BiomeIds::JUNGLE_EDGE,
			BiomeIds::JUNGLE_EDGE_MUTATED,
			BiomeIds::JUNGLE_HILLS,
			BiomeIds::JUNGLE_MUTATED
		];

		return in_array($biome, $validBiomes, true) && parent::canGenerate($chunkX, $chunkZ, $random, $chunk);
	}

	protected function getPiece(int $chunkX, int $chunkZ) : ScatteredStructurePiece {
		return new JungleTemple($this->getStart($chunkX, $chunkZ));
	}
}
