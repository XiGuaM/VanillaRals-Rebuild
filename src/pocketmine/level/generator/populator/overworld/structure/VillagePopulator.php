<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\structure;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\populator\Populator;
use pocketmine\level\generator\structure\overworld\village\VillagePiecesHelper;
use pocketmine\level\generator\structure\overworld\village\VillageRoad;
use pocketmine\level\generator\structure\overworld\village\VillageStart as VillageStructureStart;
use pocketmine\level\generator\structure\StructureStart;
use pocketmine\utils\Random;
use function array_splice;
use function count;
use function in_array;

class VillagePopulator implements Populator {
	public const SIZE = 8; //why is this 0?
	public const SPACING = 32;
	public const SEPARATION = 8;

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void {
		$biome = $chunk->getBiomeId(7, 7);
		$validBiomes = [BiomeIds::PLAINS, BiomeIds::DESERT, BiomeIds::SAVANNA, BiomeIds::TAIGA, BiomeIds::COLD_TAIGA, BiomeIds::ICE_PLAINS];

		if (!in_array($biome, $validBiomes, true)) {
			return;
		}

		$seed = $world->getSeed();

		$cX = $chunk_x < 0 ? (int) (($chunk_x - (self::SPACING - 1)) / self::SPACING) : (int) ($chunk_x / self::SPACING);
		$cZ = $chunk_z < 0 ? (int) (($chunk_z - (self::SPACING - 1)) / self::SPACING) : (int) ($chunk_z / self::SPACING);

		$random->setSeed($cX * 0x4f9939f508 + $cZ * 0x1ef1565bd5 + $seed + 0x9e7f70);

		$targetX = $cX * self::SPACING + $random->nextBoundedInt(self::SPACING - self::SEPARATION);
		$targetZ = $cZ * self::SPACING + $random->nextBoundedInt(self::SPACING - self::SEPARATION);

		if ($chunk_x !== $targetX || $chunk_z !== $targetZ) {
			return;
		}

		$start = new VillageStart($world, $chunk_x, $chunk_z);
		$start->generatePieces($world, $chunk_x, $chunk_z);

		if (!$start->isValid()) {
			return;
		}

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

class VillageStart extends StructureStart {
	private bool $valid = false;

	public function __construct(ChunkManager $level, int $chunkX, int $chunkZ) {
		parent::__construct($level, $chunkX, $chunkZ);
	}

	public function generatePieces(ChunkManager $level, int $chunkX, int $chunkZ) : void {
		$weightedPieces = VillagePiecesHelper::getStructureVillageWeightedPieceList($this->random, VillagePopulator::SIZE);

		$start = new VillageStructureStart($level, 0, $this->random, ($chunkX << 4) + 2, ($chunkZ << 4) + 2, $weightedPieces, VillagePopulator::SIZE);
		$this->pieces[] = $start;
		$start->addChildren($start, $this->pieces, $this->random);

		$pendingRoads = &$start->pendingRoads;
		$pendingHouses = &$start->pendingHouses;

		while (!empty($pendingRoads) || !empty($pendingHouses)) {
			if (empty($pendingRoads)) {
				$index = $this->random->nextBoundedInt(count($pendingHouses));
				$house = $pendingHouses[$index];
				array_splice($pendingHouses, $index, 1);
				$house->addChildren($start, $this->pieces, $this->random);
			} else {
				$index = $this->random->nextBoundedInt(count($pendingRoads));
				$road = $pendingRoads[$index];
				array_splice($pendingRoads, $index, 1);
				$road->addChildren($start, $this->pieces, $this->random);
			}
		}

		$this->calculateBoundingBox();

		$houseCount = 0;
		foreach ($this->pieces as $piece) {
			if (!($piece instanceof VillageRoad)) {
				$houseCount++;
			}
		}
		$this->valid = $houseCount > 2;
	}

	public function isValid() : bool {
		return $this->valid;
	}

	public function getType() : string {
		return "Village";
	}
}
