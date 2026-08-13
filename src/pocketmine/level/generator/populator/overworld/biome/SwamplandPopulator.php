<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\block\Block;
use pocketmine\block\Flower as FlowerBlock;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\decorator\overworld\MushroomDecorator;
use pocketmine\level\generator\decorator\overworld\types\FlowerDecoration;
use pocketmine\level\generator\decorator\overworld\types\TreeDecoration;
use pocketmine\level\generator\decorator\overworld\WaterLilyDecorator;
use pocketmine\level\generator\object\overworld\tree\SwampTree;
use pocketmine\utils\Random;

class SwamplandPopulator extends BiomePopulator{

	/** @var TreeDecoration[] */
	protected static $TREES;

	/** @var FlowerDecoration[] */
	protected static $FLOWERS;

	protected static function initTrees(){
		self::$TREES = [
			new TreeDecoration(SwampTree::class, 1)
		];
	}

	protected static function initFlowers(){
		self::$FLOWERS = [
			new FlowerDecoration(Block::RED_FLOWER, FlowerBlock::TYPE_BLUE_ORCHID, 1)
		];
	}

	private $swampland_brown_mushroom_decorator;
	private $swampland_red_mushroom_decorator;
	private $waterlily_decorator;

	public function __construct(){
		$this->swampland_brown_mushroom_decorator = new MushroomDecorator(Block::BROWN_MUSHROOM);
		$this->swampland_red_mushroom_decorator = new MushroomDecorator(Block::RED_MUSHROOM);
		$this->waterlily_decorator = new WaterLilyDecorator();
		parent::__construct();
	}

	protected function initPopulators(){
		$this->sand_patch_decorator->setAmount(0);
		$this->gravel_patch_decorator->setAmount(0);
		$this->tree_decorator->setAmount(2);
		$this->tree_decorator->setTrees(...self::$TREES);
		$this->flower_decorator->setAmount(1);
		$this->flower_decorator->setFlowers(...self::$FLOWERS);
		$this->tall_grass_decorator->setAmount(5);
		$this->dead_bush_decorator->setAmount(1);
		$this->sugar_cane_decorator->setAmount(20);
		$this->swampland_brown_mushroom_decorator->setAmount(8);
		$this->swampland_red_mushroom_decorator->setAmount(8);
		$this->waterlily_decorator->setAmount(4);
	}

	public function getBiomes(){
		return [BiomeIds::SWAMPLAND, BiomeIds::SWAMPLAND_MUTATED];
	}

	protected function populateOnGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		parent::populateOnGround($world, $random, $chunk_x, $chunk_z, $chunk);
		$this->swampland_brown_mushroom_decorator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		$this->swampland_red_mushroom_decorator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		$this->waterlily_decorator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
	}
}

SwamplandPopulator::init();
