<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\decorator\overworld\MelonDecorator;
use pocketmine\level\generator\decorator\overworld\types\TreeDecoration;
use pocketmine\level\generator\object\overworld\tree\BigOakTree;
use pocketmine\level\generator\object\overworld\tree\CocoaTree;
use pocketmine\level\generator\object\overworld\tree\JungleBush;
use pocketmine\level\generator\object\overworld\tree\MegaJungleTree;
use pocketmine\utils\Random;

class JunglePopulator extends BiomePopulator{

	/** @var TreeDecoration[] */
	protected static $TREES;

	protected static function initTrees(){
		self::$TREES = [
			new TreeDecoration(BigOakTree::class, 10),
			//new TreeDecoration(JungleBush::class, 45),
			new TreeDecoration(MegaJungleTree::class, 15),
			new TreeDecoration(CocoaTree::class, 30)
		];
	}

	protected MelonDecorator $melon_decorator;

	public function __construct(){
		$this->melon_decorator = new MelonDecorator();
		parent::__construct();
	}

	protected function initPopulators(){
		$this->tree_decorator->setAmount(50);
		$this->tree_decorator->setTrees(...self::$TREES);
		$this->flower_decorator->setAmount(4);
		$this->flower_decorator->setFlowers(...self::$FLOWERS);
		$this->tall_grass_decorator->setAmount(25);
		$this->tall_grass_decorator->setFernDensity(0.25);
	}

	public function getBiomes(){
		return [BiomeIds::JUNGLE, BiomeIds::JUNGLE_HILLS, BiomeIds::JUNGLE_MUTATED];
	}

	protected function populateOnGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$source_x = $chunk_x << Chunk::COORD_BIT_SIZE;
		$source_z = $chunk_z << Chunk::COORD_BIT_SIZE;

		for($i = 0; $i < 7; ++$i){
			$x = $random->nextBoundedInt(16);
			$z = $random->nextBoundedInt(16);
			$y = $chunk->getHighestBlockAt($x, $z);
			$bush = new JungleBush($random);
			$bush->generate($world, $random, $source_x + $x, $y, $source_z + $z);
		}

		parent::populateOnGround($world, $random, $chunk_x, $chunk_z, $chunk);
		$this->melon_decorator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
	}
}

JunglePopulator::init();
