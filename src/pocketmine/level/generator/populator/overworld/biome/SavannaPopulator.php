<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\block\Block;
use pocketmine\block\DoublePlant;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\decorator\overworld\types\DoublePlantDecoration;
use pocketmine\level\generator\decorator\overworld\types\TreeDecoration;
use pocketmine\level\generator\object\overworld\tree\AcaciaTree;
use pocketmine\level\generator\object\overworld\tree\GenericTree;

class SavannaPopulator extends BiomePopulator{

	/** @var DoublePlantDecoration[] */
	protected static $DOUBLE_PLANTS;

	/** @var TreeDecoration[] */
	protected static $TREES;

	public static function init(){
		parent::init();
		self::$DOUBLE_PLANTS = [
			new DoublePlantDecoration(Block::DOUBLE_PLANT, DoublePlant::DOUBLE_TALLGRASS, 1)
		];
	}

	protected static function initTrees(){
		self::$TREES = [
			new TreeDecoration(AcaciaTree::class, 4),
			new TreeDecoration(GenericTree::class, 4)
		];
	}

	protected function initPopulators(){
		$this->double_plant_decorator->setAmount(7);
		$this->double_plant_decorator->setDoublePlants(...self::$DOUBLE_PLANTS);
		$this->tree_decorator->setAmount(1);
		$this->tree_decorator->setTrees(...self::$TREES);
		$this->flower_decorator->setAmount(4);
		$this->tall_grass_decorator->setAmount(20);
	}

	public function getBiomes(){
		return [BiomeIds::SAVANNA, BiomeIds::SAVANNA_PLATEAU];
	}
}
SavannaPopulator::init();
