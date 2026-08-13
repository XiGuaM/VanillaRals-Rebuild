<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\overworld\CactusDecorator;
use pocketmine\level\generator\decorator\overworld\DeadBushDecorator;
use pocketmine\level\generator\decorator\overworld\DoublePlantDecorator;
use pocketmine\level\generator\decorator\overworld\FlowerDecorator;
use pocketmine\level\generator\decorator\overworld\LakeDecorator;
use pocketmine\level\generator\decorator\overworld\MushroomDecorator;
use pocketmine\level\generator\decorator\overworld\PumpkinDecorator;
use pocketmine\level\generator\decorator\overworld\SugarCaneDecorator;
use pocketmine\level\generator\decorator\overworld\SurfaceCaveDecorator;
use pocketmine\level\generator\decorator\overworld\TallGrassDecorator;
use pocketmine\level\generator\decorator\overworld\TreeDecorator;
use pocketmine\level\generator\decorator\overworld\types\FlowerDecoration;
use pocketmine\level\generator\decorator\overworld\types\TreeDecoration;
use pocketmine\level\generator\decorator\overworld\UnderwaterDecorator;
use pocketmine\level\generator\object\overworld\tree\BigOakTree;
use pocketmine\level\generator\object\overworld\tree\GenericTree;
use pocketmine\level\generator\populator\overworld\OrePopulator;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;
use function array_push;
use const PHP_INT_MIN;

class BiomePopulator implements Populator{

	/** @var TreeDecoration[] */
	protected static $TREES;

	/** @var FlowerDecoration[] */
	protected static $FLOWERS;

	public static function init(){
		static::initTrees();
		static::initFlowers();
	}

	protected static function initTrees(){
		self::$TREES = [
			new TreeDecoration(BigOakTree::class, 1),
			new TreeDecoration(GenericTree::class, 9)
		];
	}

	protected static function initFlowers(){
		self::$FLOWERS = [
			new FlowerDecoration(Block::DANDELION, 0, 2),
			new FlowerDecoration(Block::POPPY, 0, 1)
		];
	}

	protected $water_lake_decorator;
	protected $lava_lake_decorator;
	protected $ore_populator;
	protected $sand_patch_decorator;
	protected $clay_patch_decorator;
	protected $gravel_patch_decorator;
	protected $double_plant_decorator;
	protected $tree_decorator;
	protected $flower_decorator;
	protected $tall_grass_decorator;
	protected $dead_bush_decorator;
	protected $brown_mushroom_decorator;
	protected $red_mushroom_decorator;
	protected $sugar_cane_decorator;
	protected $pumpkin_decorator;
	protected $cactus_decorator;
	protected $surface_cave_decorator;

	protected $desert_well_decorator;
	protected $dungeon_populator;
	protected $village_decorator;

	/** @var Populator[] */
	private $in_ground_populators = [];

	/** @var Populator[] */
	private $on_ground_populators = [];

	/**
	 * Creates a populator for lakes; dungeons; caves; ores; sand, gravel and clay patches; desert
	 * wells; and vegetation.
	 */
	public function __construct(){
		$this->water_lake_decorator = new LakeDecorator(Block::STILL_WATER, 4);
		$this->lava_lake_decorator = new LakeDecorator(Block::STILL_LAVA, 8, 8);
		$this->ore_populator = new OrePopulator();
		$this->sand_patch_decorator = new UnderwaterDecorator(Block::SAND);
		$this->clay_patch_decorator = new UnderwaterDecorator(Block::CLAY_BLOCK);
		$this->gravel_patch_decorator = new UnderwaterDecorator(Block::GRAVEL);
		$this->double_plant_decorator = new DoublePlantDecorator();
		$this->tree_decorator = new TreeDecorator();
		$this->flower_decorator = new FlowerDecorator();
		$this->tall_grass_decorator = new TallGrassDecorator();
		$this->dead_bush_decorator = new DeadBushDecorator();
		$this->brown_mushroom_decorator = new MushroomDecorator(Block::BROWN_MUSHROOM);
		$this->red_mushroom_decorator = new MushroomDecorator(Block::RED_MUSHROOM);
		$this->sugar_cane_decorator = new SugarCaneDecorator();
		$this->pumpkin_decorator = new PumpkinDecorator();
		$this->cactus_decorator = new CactusDecorator();
		$this->surface_cave_decorator = new SurfaceCaveDecorator();

		array_push($this->in_ground_populators,
			$this->water_lake_decorator,
			$this->lava_lake_decorator,
			$this->surface_cave_decorator,
			$this->ore_populator,
			$this->sand_patch_decorator,
			$this->clay_patch_decorator,
			$this->gravel_patch_decorator
		);

		array_push($this->on_ground_populators,
			$this->double_plant_decorator,
			$this->tree_decorator,
			$this->flower_decorator,
			$this->tall_grass_decorator,
			$this->dead_bush_decorator,
			$this->brown_mushroom_decorator,
			$this->red_mushroom_decorator,
			$this->sugar_cane_decorator,
			$this->pumpkin_decorator,
			$this->cactus_decorator
		);

		$this->initPopulators();
	}

	protected function initPopulators(){
		$this->water_lake_decorator->setAmount(1);
		$this->lava_lake_decorator->setAmount(1);
		$this->surface_cave_decorator->setAmount(1);
		$this->sand_patch_decorator->setAmount(3);
		$this->sand_patch_decorator->setRadii(7, 2);
		$this->sand_patch_decorator->setOverridableBlocks(Block::DIRT, Block::GRASS);
		$this->clay_patch_decorator->setAmount(1);
		$this->clay_patch_decorator->setRadii(4, 1);
		$this->clay_patch_decorator->setOverridableBlocks(Block::DIRT);
		$this->gravel_patch_decorator->setAmount(1);
		$this->gravel_patch_decorator->setRadii(6, 2);
		$this->gravel_patch_decorator->setOverridableBlocks(Block::DIRT, Block::GRASS);

		$this->double_plant_decorator->setAmount(0);
		$this->tree_decorator->setAmount(PHP_INT_MIN);
		$this->tree_decorator->setTrees(...self::$TREES);
		$this->flower_decorator->setAmount(2);
		$this->flower_decorator->setFlowers(...self::$FLOWERS);
		$this->tall_grass_decorator->setAmount(1);
		$this->dead_bush_decorator->setAmount(0);
		$this->brown_mushroom_decorator->setAmount(1);
		$this->brown_mushroom_decorator->setDensity(0.25);
		$this->red_mushroom_decorator->setAmount(1);
		$this->red_mushroom_decorator->setDensity(0.125);
		$this->sugar_cane_decorator->setAmount(10);
		$this->cactus_decorator->setAmount(0);
	}

	/**
	 * Returns an array of biome ids or null if this populator targets all
	 * biomes.
	 *
	 * @return int[]|null
	 */
	public function getBiomes(){
		return null;
	}

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$this->populateInGround($world, $random, $chunk_x, $chunk_z, $chunk);
		$this->populateOnGround($world, $random, $chunk_x, $chunk_z, $chunk);
	}

	protected function populateInGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		foreach($this->in_ground_populators as $populator){
			$populator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		}
	}

	protected function populateOnGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		foreach($this->on_ground_populators as $populator){
			$populator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		}
	}
}

BiomePopulator::init();
