<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\level\generator\biome\BiomeIds;

class DesertPopulator extends BiomePopulator{

	protected function initPopulators(){
		$this->water_lake_decorator->setAmount(0);
		$this->dead_bush_decorator->setAmount(2);
		$this->sugar_cane_decorator->setAmount(60);
		$this->cactus_decorator->setAmount(10);
	}

	public function getBiomes(){
		return [BiomeIds::DESERT, BiomeIds::DESERT_HILLS];
	}
}
