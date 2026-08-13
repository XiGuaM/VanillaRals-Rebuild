<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\block\Block;
use pocketmine\block\DoublePlant;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\decorator\overworld\types\DoublePlantDecoration;

class SunflowerPlainsPopulator extends PlainsPopulator{

	/** @var DoublePlantDecoration[] */
	private static $DOUBLE_PLANTS;

	public static function init(){
		parent::init();
		self::$DOUBLE_PLANTS = [
			new DoublePlantDecoration(Block::DOUBLE_PLANT, DoublePlant::SUNFLOWER, 1)//向日葵
		];
	}

	protected function initPopulators(){
		$this->double_plant_decorator->setAmount(10);
		$this->double_plant_decorator->setDoublePlants(...self::$DOUBLE_PLANTS);
	}

	public function getBiomes(){
		return [BiomeIds::SUNFLOWER_PLAINS];
	}
}

SunflowerPlainsPopulator::init();
