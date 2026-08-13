<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\decorator\overworld\types\TreeDecoration;
use pocketmine\level\generator\object\overworld\tree\BirchTree;
use pocketmine\level\generator\object\overworld\tree\BrownMushroomTree;
use pocketmine\level\generator\object\overworld\tree\DarkOakTree;
use pocketmine\level\generator\object\overworld\tree\GenericTree;
use pocketmine\level\generator\object\overworld\tree\RedMushroomTree;

class RoofedForestPopulator extends ForestPopulator{

	const BIOMES = [BiomeIds::ROOFED_FOREST, BiomeIds::ROOFED_FOREST_MUTATED];

	/** @var TreeDecoration[] */
	protected static $TREES;

	protected static function initTrees(){
		self::$TREES = [
			new TreeDecoration(GenericTree::class, 20),
			new TreeDecoration(BirchTree::class, 5),
			new TreeDecoration(RedMushroomTree::class, 2),
			new TreeDecoration(BrownMushroomTree::class, 2),
			new TreeDecoration(DarkOakTree::class, 50)
		];
	}

	protected function initPopulators(){
		$this->tree_decorator->setAmount(50);
		$this->tree_decorator->setTrees(...self::$TREES);
		$this->tall_grass_decorator->setAmount(4);
	}

	public function getBiomes(){
		return self::BIOMES;
	}
}

RoofedForestPopulator::init();
