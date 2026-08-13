<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\decorator\overworld\types\TreeDecoration;
use pocketmine\level\generator\object\overworld\tree\MegaSpruceTree;
use pocketmine\level\generator\object\overworld\tree\RedwoodTree;
use pocketmine\level\generator\object\overworld\tree\SpruceTree;

class MegaSpruceTaigaPopulator extends MegaTaigaPopulator{

	/** @var TreeDecoration[] */
	protected static $TREES;

	protected static function initTrees(){
		self::$TREES = [
			new TreeDecoration(SpruceTree::class, 44),
			new TreeDecoration(RedwoodTree::class, 22),
			new TreeDecoration(MegaSpruceTree::class, 33)
		];
	}

	public function getBiomes(){
		return [BiomeIds::REDWOOD_TAIGA_MUTATED, BiomeIds::REDWOOD_TAIGA_HILLS_MUTATED];
	}

	protected function initPopulators(){
		$this->tree_decorator->setTrees(...self::$TREES);
	}
}

MegaSpruceTaigaPopulator::init();
