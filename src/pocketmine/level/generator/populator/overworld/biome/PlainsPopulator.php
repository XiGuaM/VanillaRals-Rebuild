<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\block\Block;
use pocketmine\block\Flower as FlowerBlock;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\noise\glowstone\SimplexOctaveGenerator;
use pocketmine\level\generator\object\overworld\DoubleTallPlant;
use pocketmine\level\generator\object\overworld\Flower;
use pocketmine\level\generator\object\overworld\TallGrass;
use pocketmine\utils\Random;
use function count;

class PlainsPopulator extends BiomePopulator{

	/** @var Block[] */
	protected static $PLAINS_FLOWERS;

	/** @var Block[] */
	protected static $PLAINS_TULIPS;

	public static function init(){
		parent::init();

		self::$PLAINS_FLOWERS = [
			FlowerBlock::TYPE_POPPY,
			FlowerBlock::TYPE_AZURE_BLUET,
			FlowerBlock::TYPE_OXEYE_DAISY
		];

		self::$PLAINS_TULIPS = [
			FlowerBlock::TYPE_RED_TULIP,
			FlowerBlock::TYPE_ORANGE_TULIP,
			FlowerBlock::TYPE_WHITE_TULIP,
			FlowerBlock::TYPE_PINK_TULIP
		];
	}

	private $noise_gen;

	public function __construct(){
		parent::__construct();
		$this->noise_gen = SimplexOctaveGenerator::fromRandomAndOctaves(new Random(2345), 1, 0, 0, 0);
		$this->noise_gen->setScale(1 / 200.0);
	}

	protected function initPopulators(){
		$this->flower_decorator->setAmount(0);
		$this->tall_grass_decorator->setAmount(0);
	}

	public function getBiomes(){
		return [BiomeIds::PLAINS];
	}

	public function populateOnGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$source_x = $chunk_x << Chunk::COORD_BIT_SIZE;
		$source_z = $chunk_z << Chunk::COORD_BIT_SIZE;

		$flower_amount = 15;
		$tall_grass_amount = 5;
		if($this->noise_gen->noise($source_x + 8, $source_z + 8, 0, 0.5, 2.0, false) >= -0.8){
			$flower_amount = 4;
			$tall_grass_amount = 10;
			for($i = 0; $i < 7; ++$i){
				$x = $random->nextBoundedInt(16);
				$z = $random->nextBoundedInt(16);
				$y = $random->nextBoundedInt($chunk->getHighestBlockAt($x, $z) + 32);
				(new DoubleTallPlant(Block::/*DOUBLE_TALLGRASS*/AIR))->generate($world, $random, $source_x + $x, $y, $source_z + $z);
			}
		}

		$flower = match(true){
			$this->noise_gen->noise($source_x + 8, $source_z + 8, 0, 0.5, 2.0, false) < -0.8 => [Block::RED_FLOWER, self::$PLAINS_TULIPS[$random->nextBoundedInt(count(self::$PLAINS_TULIPS))]],
			$random->nextBoundedInt(3) > 0 => [Block::RED_FLOWER, self::$PLAINS_FLOWERS[$random->nextBoundedInt(count(self::$PLAINS_FLOWERS))]],
			default => [Block::DANDELION, 0]
		};

		for($i = 0; $i < $flower_amount; ++$i){
			$x = $random->nextBoundedInt(16);
			$z = $random->nextBoundedInt(16);
			$y = $random->nextBoundedInt($chunk->getHighestBlockAt($x, $z) + 32);
			(new Flower($flower[0], $flower[1]))->generate($world, $random, $source_x + $x, $y, $source_z + $z);
		}

		for($i = 0; $i < $tall_grass_amount; ++$i){
			$x = $random->nextBoundedInt(16);
			$z = $random->nextBoundedInt(16);
			$y = $random->nextBoundedInt($chunk->getHighestBlockAt($x, $z) << 1);
			(new TallGrass())->generate($world, $random, $source_x + $x, $y, $source_z + $z);
		}

		parent::populateOnGround($world, $random, $chunk_x, $chunk_z, $chunk);
	}
}

PlainsPopulator::init();
