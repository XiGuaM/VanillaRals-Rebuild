<?php

declare(strict_types=1);

namespace pocketmine\level\generator\ground;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;

class DirtAndStonePatchGroundGenerator extends GroundGenerator{

	public function generateTerrainColumn(ChunkManager $world, Random $random, int $x, int $z, int $biome, float $surface_noise){
		[$top, $ground] = match(true){
			$surface_noise > 1.75 => [Block::STONE, Block::STONE],
			$surface_noise > -0.5 => [Block::DIRT/*COARSE*/, Block::DIRT],
			default => [Block::GRASS, Block::DIRT]
		};
		$this->setTopMaterial($top);
		$this->setGroundMaterial($ground);
		parent::generateTerrainColumn($world, $random, $x, $z, $biome, $surface_noise);
	}
}
