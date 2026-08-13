<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\structure;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\populator\Populator;
use pocketmine\level\generator\structure\overworld\mineshaft\MineshaftPiece;
use pocketmine\level\generator\structure\overworld\mineshaft\MineshaftRoom;
use pocketmine\level\generator\structure\StructureStart;
use pocketmine\utils\Random;

class MineshaftPopulator implements Populator {
	protected const PROBABILITY = 4;

	/** @var array<int, bool> */
	protected static array $validBiomes = [];

	public static function initValidBiomes() : void {
		$biomes = [
			BiomeIds::OCEAN,
			BiomeIds::PLAINS,
			BiomeIds::DESERT,
			BiomeIds::EXTREME_HILLS,
			BiomeIds::FOREST,
			BiomeIds::TAIGA,
			BiomeIds::SWAMPLAND,
			BiomeIds::RIVER,
			BiomeIds::FROZEN_OCEAN,
			BiomeIds::FROZEN_RIVER,
			BiomeIds::MUSHROOM_ISLAND,
			BiomeIds::MUSHROOM_ISLAND_SHORE,
			BiomeIds::BEACH,
			BiomeIds::DESERT_HILLS,
			BiomeIds::FOREST_HILLS,
			BiomeIds::TAIGA_HILLS,
			BiomeIds::EXTREME_HILLS_EDGE,
			BiomeIds::JUNGLE,
			BiomeIds::JUNGLE_HILLS,
			BiomeIds::JUNGLE_EDGE,
			BiomeIds::DEEP_OCEAN,
			BiomeIds::STONE_BEACH,
			BiomeIds::BIRCH_FOREST,
			BiomeIds::BIRCH_FOREST_HILLS,
			BiomeIds::ROOFED_FOREST,
			BiomeIds::MEGA_TAIGA,
			BiomeIds::MEGA_TAIGA_HILLS,
			BiomeIds::EXTREME_HILLS_PLUS_TREES,
			BiomeIds::SAVANNA,
			BiomeIds::SAVANNA_PLATEAU,
			BiomeIds::MESA,
			BiomeIds::MESA_PLATEAU_STONE,
			BiomeIds::MESA_PLATEAU,
			BiomeIds::DESERT_MUTATED,
			BiomeIds::EXTREME_HILLS_MUTATED,
			BiomeIds::FLOWER_FOREST,
			BiomeIds::TAIGA_MUTATED,
			BiomeIds::SWAMPLAND_MUTATED,
			BiomeIds::JUNGLE_MUTATED,
			BiomeIds::JUNGLE_EDGE_MUTATED,
			BiomeIds::BIRCH_FOREST_MUTATED,
			BiomeIds::BIRCH_FOREST_HILLS_MUTATED,
			BiomeIds::ROOFED_FOREST_MUTATED,
			BiomeIds::SAVANNA_MUTATED,
			BiomeIds::SAVANNA_PLATEAU_MUTATED,
			BiomeIds::MESA_BRYCE,
			BiomeIds::MESA_PLATEAU_STONE_MUTATED,
			BiomeIds::MESA_PLATEAU_MUTATED
		];

		foreach ($biomes as $biome) {
			self::$validBiomes[$biome] = true;
		}
	}

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void {
		if (!isset(self::$validBiomes[$chunk->getBiomeId(7, 7)])) {
			return;
		}

		$seed = $world->getSeed();
		$random->setSeed($seed);
		$r1 = $random->nextInt();
		$r2 = $random->nextInt();
		$random->setSeed(($chunk_x * $r1) ^ ($chunk_z * $r2) ^ $seed);

		if ($random->nextBoundedInt(1000) >= self::PROBABILITY) {
			return;
		}
		$start = new MineshaftStart($world, $chunk_x, $chunk_z);
		$start->generatePieces($world, $chunk_x, $chunk_z);

		$boundingBox = $start->getBoundingBox();
		if ($boundingBox->getMinChunkX() !== $boundingBox->getMaxChunkX() ||
			$boundingBox->getMinChunkZ() !== $boundingBox->getMaxChunkZ()) {

			$generator = $world->getGeneratorInstance();
			$chunks = [];

			for ($cX = $boundingBox->getMinChunkX(); $cX <= $boundingBox->getMaxChunkX(); $cX++) {
				for ($cZ = $boundingBox->getMinChunkZ(); $cZ <= $boundingBox->getMaxChunkZ(); $cZ++) {
					$ck = $world->getChunk($cX, $cZ);
					if ($ck === null || !$ck->isGenerated()) {
						if ($ck === null) {
							$ck = $world->getChunk($cX, $cZ, true);
						}
						$chunks[] = $ck;
					}
				}
			}

			if (!empty($chunks)) {
				foreach ($chunks as $chunk) {
					$generator->generateChunk($chunk->getX(), $chunk->getZ());
				}
			}
		}

		$x = $chunk_x << 4;
		$z = $chunk_z << 4;
		$start->postProcess($world, $random, $boundingBox, $chunk_x, $chunk_z);
	}
}

class MineshaftStart extends StructureStart {
	public function __construct(ChunkManager $level, int $chunkX, int $chunkZ) {
		parent::__construct($level, $chunkX, $chunkZ);
	}

	public function generatePieces(ChunkManager $level, int $chunkX, int $chunkZ) : void {
		$chunk = $level->getChunk($chunkX, $chunkZ);
		if ($chunk === null) {
			return;
		}

		$biome = $chunk->getBiomeId(7, 7);
		$isMesa = $biome >= BiomeIds::MESA && $biome <= BiomeIds::MESA_PLATEAU ||
				  $biome >= BiomeIds::MESA_BRYCE && $biome <= BiomeIds::MESA_PLATEAU_MUTATED;
		$type = $isMesa ? MineshaftPiece::TYPE_MESA : MineshaftPiece::TYPE_NORMAL;

		$start = new MineshaftRoom(0, $this->random, ($chunkX << 4) + 2, ($chunkZ << 4) + 2, $type);
		$this->pieces[] = $start;
		$start->addChildren($start, $this->pieces, $this->random);
		$this->calculateBoundingBox();

		if ($type === MineshaftPiece::TYPE_MESA) {
			$this->moveBelowSeaLevel(64, $this->random, 40);
		} else {
			$this->moveBelowSeaLevel(64, $this->random, 10);
		}
	}

	public function getType() : string {
		return "Mineshaft";
	}
}

MineshaftPopulator::initValidBiomes();
