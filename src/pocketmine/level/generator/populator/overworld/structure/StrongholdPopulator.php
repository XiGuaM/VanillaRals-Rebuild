<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\structure;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\populator\Populator;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\overworld\stronghold\StrongholdPiecesHelper;
use pocketmine\level\generator\structure\overworld\stronghold\StrongholdStart as StrongholdStructureStart;
use pocketmine\level\generator\structure\StructureStart;
use pocketmine\utils\Random;
use function array_splice;
use function cos;
use function count;
use function min;
use function round;
use function sin;

class StrongholdPopulator implements Populator {
	protected const DISTANCE = 6;
	protected const COUNT = 32;
	protected const SPREAD = 3;

	/** @var array<int, int> */
	public array $strongholdPos = [];

	/** @var array<int, bool> */
	protected static array $validBiomes = [];

	public static function initValidBiomes() : void {
		$biomes = [
			BiomeIds::PLAINS,
			BiomeIds::DESERT,
			BiomeIds::EXTREME_HILLS,
			BiomeIds::FOREST,
			BiomeIds::TAIGA,
			BiomeIds::ICE_PLAINS,
			BiomeIds::MUSHROOM_ISLAND,
			BiomeIds::MUSHROOM_ISLAND_SHORE,
			BiomeIds::DESERT_HILLS,
			BiomeIds::FOREST_HILLS,
			BiomeIds::TAIGA_HILLS,
			BiomeIds::EXTREME_HILLS_EDGE,
			BiomeIds::JUNGLE,
			BiomeIds::JUNGLE_HILLS,
			BiomeIds::JUNGLE_EDGE,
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
			BiomeIds::SUNFLOWER_PLAINS,
			BiomeIds::DESERT_MUTATED,
			BiomeIds::EXTREME_HILLS_MUTATED,
			BiomeIds::FLOWER_FOREST,
			BiomeIds::TAIGA_MUTATED,
			BiomeIds::JUNGLE_MUTATED,
			BiomeIds::JUNGLE_EDGE_MUTATED,
			BiomeIds::BIRCH_FOREST_MUTATED,
			BiomeIds::BIRCH_FOREST_HILLS_MUTATED,
			BiomeIds::ROOFED_FOREST_MUTATED,
			BiomeIds::REDWOOD_TAIGA_MUTATED,
			BiomeIds::REDWOOD_TAIGA_HILLS_MUTATED,
			BiomeIds::EXTREME_HILLS_PLUS_TREES_MUTATED,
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

	public static function isValidBiome(int $biome) : bool{
		return isset(self::$validBiomes[$biome]);
	}

	public function __construct(int $seed){
		$rand = new Random($seed);
		$angle = $rand->nextDouble() * 6.283185307179586;
		$spread = self::SPREAD;

		$spreadCount = 0;
		$nextCount = 0;

		for ($i = 0; $i < self::COUNT; $i++) {
			$radius = (4 * self::DISTANCE + self::DISTANCE * $nextCount * 6) + ($rand->nextDouble() - 0.5) * self::DISTANCE * 2.5;
			$cx = (int) round(cos($angle) * $radius);
			$cz = (int) round(sin($angle) * $radius);

			$this->strongholdPos[] = ($cx << 32) | ($cz & 0xFFFFFFFF);

			$angle += 6.283185307179586 / $spread;
			$spreadCount++;

			if ($spreadCount === $spread) {
				$nextCount++;
				$spreadCount = 0;
				$spread += (int) (2 * $spread / ($nextCount + 1));
				$spread = min($spread, self::COUNT - $i);
				$angle += $rand->nextDouble() * 6.283185307179586;
			}
		}
	}

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void {
		if (!isset(self::$validBiomes[$chunk->getBiomeId(7, 7)])) {
			return;
		}

		$hash = ($chunk_x << 32) | ($chunk_z & 0xFFFFFFFF);
		$found = false;

		foreach ($this->strongholdPos as $pos) {
			if ($hash === $pos) {
				$found = true;
				break;
			}
		}

		if (!$found) {
			return;
		}

		$start = new StrongholdStart($world, $chunk_x, $chunk_z);
		$start->generatePieces($world, $chunk_x, $chunk_z);

		if (!$start->isValid()) {
			return;
		}

		$seed = $world->getSeed();
		$random->setSeed($seed);
		$r1 = $random->nextInt();
		$r2 = $random->nextInt();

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

class StrongholdStart extends StructureStart {
	public function __construct(ChunkManager $level, int $chunkX, int $chunkZ) {
		parent::__construct($level, $chunkX, $chunkZ);
	}

	public function generatePieces(ChunkManager $level, int $chunkX, int $chunkZ) : void {
		$count = 0;
		$seed = $level->getSeed();
		$start = null;

		do {
			$this->pieces = [];
			$this->boundingBox = BoundingBox::getUnknownBox();
			$this->random->setSeed($seed + $count);
			$count++;
			$this->random->setSeed(($chunkX * $this->random->nextInt()) ^ ($chunkZ * $this->random->nextInt()) ^ $seed);
			StrongholdPiecesHelper::resetPieces();

			$start = new StrongholdStructureStart($this->random, ($chunkX << 4) + 2, ($chunkZ << 4) + 2);
			$this->pieces[] = $start;
			$start->addChildren($start, $this->pieces, $this->random);

			$children = &$start->pendingChildren;
			while (!empty($children)) {
				$index = $this->random->nextBoundedInt(count($children));
				$child = $children[$index];
				array_splice($children, $index, 1);
				$child->addChildren($start, $this->pieces, $this->random);
			}

			$this->calculateBoundingBox();
			$this->moveBelowSeaLevel(64, $this->random, 10);

		} while (empty($this->pieces) || $start->portalRoomPiece === null);
	}

	public function getType() : string {
		return "Stronghold";
	}
}

StrongholdPopulator::initValidBiomes();
