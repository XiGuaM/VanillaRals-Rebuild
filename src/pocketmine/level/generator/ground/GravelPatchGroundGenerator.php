<?php

declare(strict_types=1);

namespace pocketmine\level\generator\ground;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;

class GravelPatchGroundGenerator extends GroundGenerator{

	public function generateTerrainColumn(ChunkManager $world, Random $random, int $x, int $z, int $biome, float $surface_noise){
		if($surface_noise < -1.0 || $surface_noise > 2.0){
			$this->setTopMaterial(Block::GRAVEL);
			$this->setGroundMaterial(Block::GRAVEL);
		}else{
			$this->setTopMaterial(Block::GRASS);
			$this->setGroundMaterial(Block::DIRT);
		}

		parent::generateTerrainColumn($world, $random, $x, $z, $biome, $surface_noise);
	}
}
