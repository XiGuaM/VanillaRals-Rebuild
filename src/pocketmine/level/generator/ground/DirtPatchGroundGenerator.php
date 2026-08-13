<?php

declare(strict_types=1);

namespace pocketmine\level\generator\ground;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;

class DirtPatchGroundGenerator extends GroundGenerator{

	public function generateTerrainColumn(ChunkManager $world, Random $random, int $x, int $z, int $biome, float $surface_noise){
		$this->setTopMaterial(match(true){
			$surface_noise > 1.75 => Block::DIRT/*COARSE*/,
			$surface_noise > -0.95 => Block::PODZOL,
			default => Block::GRASS
		});
		$this->setGroundMaterial(Block::DIRT);
		parent::generateTerrainColumn($world, $random, $x, $z, $biome, $surface_noise);
	}
}
