<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\utils\Random;

class VillageStart extends VillageWell {
	/** @var StructurePiece[] */
	public array $pendingHouses = [];
	/** @var StructurePiece[] */
	public array $pendingRoads = [];
	public ?VillagePieceWeight $previousPiece = null;

	public function __construct(public ChunkManager $world, int $genDepth, Random $random, int $x, int $z, /** @var VillagePieceWeight[] */
	public array $availablePieces, public int $size) {
		parent::__construct(null, $genDepth, $random, $x, $z);

		$chunk = $this->world->getChunk($x >> 4, $z >> 4);
		if ($chunk !== null) {
			$biome = $chunk->getBiomeId($x & 0xF, $z & 0xF);
			if ($biome === 2) { // DESERT
				$this->setType(self::TYPE_DESERT);
			} elseif ($biome === 35) { // SAVANNA
				$this->setType(self::TYPE_SAVANNA);
			} elseif ($biome === 5) { // TAIGA
				$this->setType(self::TYPE_TAIGA);
			} elseif ($biome === 12 || $biome === 30) { // ICE_PLAINS, COLD_TAIGA
				$this->setType(self::TYPE_COLD);
			} else {
				$this->setType(self::TYPE_PLAINS);
			}
		} else {
			$this->setType(self::TYPE_PLAINS);
		}

		$this->isZombieVillage = $random->nextBoundedInt(50) === 0;
		$this->yOffset = 2;
	}

	public function getType() : string {
		return "ViStart";
	}

	public function getBoundingBox() : ?BoundingBox {
		return $this->boundingBox;
	}
}
