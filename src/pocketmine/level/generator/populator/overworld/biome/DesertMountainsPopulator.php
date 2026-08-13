<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\level\generator\biome\BiomeIds;

class DesertMountainsPopulator extends DesertPopulator{

	protected function initPopulators(){
		$this->water_lake_decorator->setAmount(1);
	}

	public function getBiomes(){
		return [BiomeIds::DESERT_MUTATED];
	}
}
