<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\decorator\overworld\types\TreeDecoration;
use pocketmine\level\generator\object\overworld\tree\RedwoodTree;

class IcePlainsPopulator extends BiomePopulator{

	/** @var TreeDecoration[] */
	protected static $TREES;

	protected static function initTrees(){
		self::$TREES = [
			new TreeDecoration(RedwoodTree::class, 1)
		];
	}

	public function getBiomes(){
		return [BiomeIds::ICE_PLAINS, BiomeIds::ICE_MOUNTAINS];
	}

	protected function initPopulators(){
		$this->tree_decorator->setAmount(0);
		$this->tree_decorator->setTrees(...self::$TREES);
		$this->flower_decorator->setAmount(0);
	}
}

IcePlainsPopulator::init();
