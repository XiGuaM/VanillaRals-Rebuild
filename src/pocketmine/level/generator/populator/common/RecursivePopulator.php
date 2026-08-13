<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\common;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;

abstract class RecursivePopulator implements Populator {

	protected $range = 8;
	protected $rand;
	protected $world;

	public function __construct() {
		$this->rand = new Random(0);
	}

	public function populate(ChunkManager $world, Random $random, int $chunkX, int $chunkZ, Chunk $chunk) {
		if ($random !== null) {
			$this->rand = $random;
		}

		$range = $this->range;
		$this->world = $world;

		$seed = $world->getSeed();
		$this->rand->setSeed($seed);
		$j = $this->rand->nextLong();
		$k = $this->rand->nextLong();

		for ($l = $chunkX - $range; $l <= $chunkX + $range; ++$l) {
			for ($i1 = $chunkZ - $range; $i1 <= $chunkZ + $range; ++$i1) {
				$j1 = $l * $j;
				$k1 = $i1 * $k;
				$this->rand->setSeed((int) $j1 ^ (int) $k1 ^ $seed);
				$this->recursiveGenerate($world, $l, $i1, $chunkX, $chunkZ, $chunk);
			}
		}
	}

	public static function setupChunkSeed(int $seed, Random $rand, int $chunkX, int $chunkZ) {
		$rand->setSeed($seed);
		$i = $rand->nextLong();
		$j = $rand->nextLong();
		$k = $chunkX * $i;
		$l = $chunkZ * $j;
		$rand->setSeed($k ^ $l ^ $seed);
	}

	abstract protected function recursiveGenerate(ChunkManager $world, int $chunkX, int $chunkZ, int $originalX, int $originalZ, Chunk $chunk);
}
