<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\structure;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\Level;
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
	private array $starts = [];
	private array $processedPieces = [];

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void {
		$seed = $world->getSeed();
		$regionMinX = self::regionCoordinate($chunk_x - 12);
		$regionMaxX = self::regionCoordinate($chunk_x + 12);
		$regionMinZ = self::regionCoordinate($chunk_z - 12);
		$regionMaxZ = self::regionCoordinate($chunk_z + 12);

		for ($regionX = $regionMinX; $regionX <= $regionMaxX; ++$regionX) {
			for ($regionZ = $regionMinZ; $regionZ <= $regionMaxZ; ++$regionZ) {
				$random->setSeed($regionX * 0x4f9939f508 + $regionZ * 0x1ef1565bd5 + $seed + 0x9e7f70);
				$targetX = $regionX * self::SPACING + $random->nextBoundedInt(self::SPACING - self::SEPARATION);
				$targetZ = $regionZ * self::SPACING + $random->nextBoundedInt(self::SPACING - self::SEPARATION);
				if (abs($targetX - $chunk_x) > 12 || abs($targetZ - $chunk_z) > 12) continue;

				$key = $targetX . ":" . $targetZ;
				if (!isset($this->starts[$key])) {
					$origin = $world->getChunk($targetX, $targetZ, false);
					if ($origin === null || !$origin->isGenerated() || !self::isVillageBiome($origin->getBiomeId(7, 7))) continue;
					$start = new VillageStart($world, $targetX, $targetZ);
					$start->generatePieces($world, $targetX, $targetZ);
					if (!$start->isValid()) continue;
					$this->starts[$key] = $start;
				}

				$start = $this->starts[$key];
				$structureBox = $start->getBoundingBox();
				if ($chunk_x < $structureBox->getMinChunkX() || $chunk_x > $structureBox->getMaxChunkX() ||
					$chunk_z < $structureBox->getMinChunkZ() || $chunk_z > $structureBox->getMaxChunkZ()) continue;
				foreach ($start->getPieces() as $pieceIndex => $piece) {
					if (isset($this->processedPieces[$key][$pieceIndex])) continue;
					$pieceBox = $piece->getBoundingBox();
					if ($pieceBox === null) continue;
					$ready = true;
					for ($x = $pieceBox->getMinChunkX(); $x <= $pieceBox->getMaxChunkX() && $ready; ++$x) {
						for ($z = $pieceBox->getMinChunkZ(); $z <= $pieceBox->getMaxChunkZ(); ++$z) {
							$covered = $world->getChunk($x, $z, false);
							if ($covered === null || !$covered->isGenerated() || ($world instanceof Level && $world->isChunkPopulationPending($x, $z))) {
								$ready = false;
								break;
							}
						}
					}
					if (!$ready) continue;
					$processingBox = new \pocketmine\level\generator\structure\BoundingBox($pieceBox->x0, 0, $pieceBox->z0, $pieceBox->x1, 255, $pieceBox->z1);
					$random->setSeed((($targetX * 341873128712) ^ ($targetZ * 132897987541) ^ $seed) + $pieceIndex);
					$piece->postProcess($world, $random, $processingBox, $targetX, $targetZ);
					$this->processedPieces[$key][$pieceIndex] = true;
				}
			}
		}
	}

	private static function regionCoordinate(int $chunk) : int {
		return $chunk < 0 ? intdiv($chunk - (self::SPACING - 1), self::SPACING) : intdiv($chunk, self::SPACING);
	}

	private static function isVillageBiome(int $biome) : bool {
		return in_array($biome, [BiomeIds::PLAINS, BiomeIds::DESERT, BiomeIds::SAVANNA, BiomeIds::TAIGA, BiomeIds::COLD_TAIGA, BiomeIds::ICE_PLAINS], true);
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
