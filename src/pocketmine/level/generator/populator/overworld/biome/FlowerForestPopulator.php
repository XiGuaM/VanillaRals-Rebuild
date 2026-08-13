<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\block\Block;
use pocketmine\block\Flower as FlowerBlock;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\noise\glowstone\SimplexOctaveGenerator;
use pocketmine\level\generator\object\overworld\Flower;
use pocketmine\utils\Random;
use function count;

class FlowerForestPopulator extends ForestPopulator{

	/** @var Block[] */
	private static $FOREST_FLOWERS;

	protected static function initFlowers(){
		self::$FOREST_FLOWERS = [
			[Block::POPPY, 0],
			[Block::POPPY, 0],
			[Block::DANDELION, 0],
			[Block::RED_FLOWER, FlowerBlock::TYPE_ALLIUM],
			[Block::RED_FLOWER, FlowerBlock::TYPE_AZURE_BLUET],
			[Block::RED_FLOWER, FlowerBlock::TYPE_RED_TULIP],
			[Block::RED_FLOWER, FlowerBlock::TYPE_ORANGE_TULIP],
			[Block::RED_FLOWER, FlowerBlock::TYPE_WHITE_TULIP],
			[Block::RED_FLOWER, FlowerBlock::TYPE_PINK_TULIP],
			[Block::RED_FLOWER, FlowerBlock::TYPE_OXEYE_DAISY]
		];
	}

	private $noise_gen;

	protected function initPopulators(){
		parent::initPopulators();
		$this->tree_decorator->setAmount(6);
		$this->flower_decorator->setAmount(0);
		$this->double_plant_lowering_amount = 1;
		$this->noise_gen = SimplexOctaveGenerator::fromRandomAndOctaves(new Random(2345), 1, 0, 0, 0);
		$this->noise_gen->setScale(1 / 48.0);
	}

	public function getBiomes(){
		return [BiomeIds::FLOWER_FOREST];
	}

	public function populateOnGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		parent::populateOnGround($world, $random, $chunk_x, $chunk_z, $chunk);

		$source_x = $chunk_x << Chunk::COORD_BIT_SIZE;
		$source_z = $chunk_z << Chunk::COORD_BIT_SIZE;

		for($i = 0; $i < 100; ++$i){
			$x = $random->nextBoundedInt(16);
			$z = $random->nextBoundedInt(16);
			$y = $random->nextBoundedInt($chunk->getHighestBlockAt($x, $z) + 32);
			$noise = ($this->noise_gen->noise($x, $z, 0.5, 0, 2.0, false) + 1.0) / 2.0;
			$noise = $noise < 0 ? 0 : ($noise > 0.9999 ? 0.9999 : $noise);
			$flower = self::$FOREST_FLOWERS[(int) ($noise * count(self::$FOREST_FLOWERS))];
			(new Flower($flower[0], $flower[1]))->generate($world, $random, $source_x + $x, $y, $source_z + $z);
		}
	}
}

FlowerForestPopulator::init();
