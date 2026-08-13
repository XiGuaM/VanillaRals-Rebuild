<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\decorator\overworld\types\TreeDecoration;
use pocketmine\level\generator\object\overworld\tree\BirchTree;
use pocketmine\level\generator\object\overworld\tree\TallBirchTree;

class BirchForestMountainsPopulator extends ForestPopulator{

	const BIOMES = [BiomeIds::BIRCH_FOREST_MUTATED, BiomeIds::BIRCH_FOREST_HILLS_MUTATED];

	/** @var TreeDecoration[] */
	protected static $TREES;

	protected static function initTrees(){
		self::$TREES = [
			new TreeDecoration(BirchTree::class, 1),
			new TreeDecoration(TallBirchTree::class, 1)
		];
	}

	protected function initPopulators(){
		$this->tree_decorator->setTrees(...self::$TREES);
	}

	public function getBiomes(){
		return self::BIOMES;
	}
}

BirchForestMountainsPopulator::init();
