<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\block\Block;
use pocketmine\block\DoublePlant;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\decorator\overworld\MushroomDecorator;
use pocketmine\level\generator\decorator\overworld\types\DoublePlantDecoration;
use pocketmine\level\generator\decorator\overworld\types\TreeDecoration;
use pocketmine\level\generator\object\overworld\tree\RedwoodTree;
use pocketmine\level\generator\object\overworld\tree\SpruceTree;
use pocketmine\utils\Random;

class TaigaPopulator extends BiomePopulator{

	/** @var DoublePlantDecoration[] */
	protected static $DOUBLE_PLANTS;

	/** @var TreeDecoration[] */
	protected static $TREES;

	public static function init(){
		parent::init();
		self::$DOUBLE_PLANTS = [
			new DoublePlantDecoration(Block::DOUBLE_PLANT, DoublePlant::LARGE_FERN, 1)
		];
	}

	protected static function initTrees(){
		self::$TREES = [
			new TreeDecoration(SpruceTree::class, 2),
			new TreeDecoration(RedwoodTree::class, 1)
		];
	}

	protected $taiga_brown_mushroom_decorator;
	protected $taiga_red_mushroom_decorator;

	public function __construct(){
		$this->taiga_brown_mushroom_decorator = new MushroomDecorator(Block::BROWN_MUSHROOM);
		$this->taiga_red_mushroom_decorator = new MushroomDecorator(Block::RED_MUSHROOM);
		parent::__construct();
	}

	protected function initPopulators(){
		$this->double_plant_decorator->setAmount(7);
		$this->double_plant_decorator->setDoublePlants(...self::$DOUBLE_PLANTS);
		$this->tree_decorator->setAmount(10);
		$this->tree_decorator->setTrees(...self::$TREES);
		$this->tall_grass_decorator->setFernDensity(0.8);
		$this->dead_bush_decorator->setAmount(1);
		$this->taiga_brown_mushroom_decorator->setAmount(1);
		$this->taiga_brown_mushroom_decorator->setUseFixedHeightRange();
		$this->taiga_brown_mushroom_decorator->setDensity(0.25);
		$this->taiga_red_mushroom_decorator->setAmount(1);
		$this->taiga_red_mushroom_decorator->setDensity(0.125);
	}

	public function getBiomes(){
		return [BiomeIds::TAIGA, BiomeIds::TAIGA_HILLS, BiomeIds::TAIGA_MUTATED, BiomeIds::COLD_TAIGA, BiomeIds::COLD_TAIGA_HILLS, BiomeIds::COLD_TAIGA_MUTATED];
	}

	protected function populateOnGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		parent::populateOnGround($world, $random, $chunk_x, $chunk_z, $chunk);
		$this->taiga_brown_mushroom_decorator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		$this->taiga_red_mushroom_decorator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
	}
}
TaigaPopulator::init();
