<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\decorator\overworld\StoneBoulderDecorator;
use pocketmine\level\generator\decorator\overworld\types\TreeDecoration;
use pocketmine\level\generator\object\overworld\tree\MegaPineTree;
use pocketmine\level\generator\object\overworld\tree\MegaSpruceTree;
use pocketmine\level\generator\object\overworld\tree\RedwoodTree;
use pocketmine\level\generator\object\overworld\tree\SpruceTree;
use pocketmine\utils\Random;

class MegaTaigaPopulator extends TaigaPopulator{

	/** @var TreeDecoration[] */
	protected static $TREES;

	protected static function initTrees(){
		self::$TREES = [
			new TreeDecoration(SpruceTree::class, 45),
			new TreeDecoration(RedwoodTree::class, 30),
			new TreeDecoration(MegaPineTree::class, 23),
			new TreeDecoration(MegaSpruceTree::class, 3)
		];
	}

	public function getBiomes(){
		return [BiomeIds::MEGA_TAIGA, BiomeIds::MEGA_TAIGA_HILLS];
	}

	protected StoneBoulderDecorator $stone_boulder_decorator;

	public function __construct(){
		parent::__construct();
		$this->stone_boulder_decorator = new StoneBoulderDecorator();
	}

	protected function initPopulators(){
		$this->tree_decorator->setTrees(...self::$TREES);
		$this->tall_grass_decorator->setAmount(7);
		$this->dead_bush_decorator->setAmount(0);
		$this->taiga_brown_mushroom_decorator->setAmount(3);
		$this->taiga_red_mushroom_decorator->setAmount(3);
	}

	protected function populateOnGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$this->stone_boulder_decorator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		parent::populateOnGround($world, $random, $chunk_x, $chunk_z, $chunk);
	}
}

MegaTaigaPopulator::init();
