<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\decorator\overworld\types\TreeDecoration;
use pocketmine\level\generator\object\overworld\tree\BigOakTree;
use pocketmine\level\generator\object\overworld\tree\CocoaTree;

class JungleEdgePopulator extends JunglePopulator{

	/** @var TreeDecoration[] */
	protected static $TREES;

	protected static function initTrees(){
		self::$TREES = [
			new TreeDecoration(BigOakTree::class, 10),
			new TreeDecoration(CocoaTree::class, 45)
		];
	}

	protected function initPopulators(){
		$this->tree_decorator->setAmount(2);
		$this->tree_decorator->setTrees(...self::$TREES);
	}

	public function getBiomes(){
		return [BiomeIds::JUNGLE_EDGE, BiomeIds::JUNGLE_EDGE_MUTATED];
	}
}
JungleEdgePopulator::init();
