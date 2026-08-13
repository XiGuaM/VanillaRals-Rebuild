<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\structure;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;
use function in_array;

class DesertWellPopulator implements Populator {

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void {
		$biome = $chunk->getBiomeId(7, 7);
		$validBiomes = [BiomeIds::DESERT, BiomeIds::DESERT_HILLS, BiomeIds::DESERT_MUTATED];

		if (!in_array($biome, $validBiomes, true)) {
			return;
		}

		if ($random->nextBoundedInt(500) !== 0) {
			return;
		}

		$x = ($chunk_x << 4) + $random->nextBoundedInt(16);
		$z = ($chunk_z << 4) + $random->nextBoundedInt(16);
		$y = $this->getHighestWorkableBlock($world, $x, $z, $chunk);

		if ($y > 128) {
			return;
		}

		if ($world->getBlockIdAt($x, $y, $z) !== BlockIds::SAND) {
			return;
		}

		for ($dx = -2; $dx <= 2; $dx++) {
			for ($dz = -2; $dz <= 2; $dz++) {
				$id1 = $world->getBlockIdAt($x + $dx, $y - 1, $z + $dz);
				$id2 = $world->getBlockIdAt($x + $dx, $y - 2, $z + $dz);
				if ($id1 === BlockIds::AIR && $id2 === BlockIds::AIR) {
					return;
				}
			}
		}

		for ($dy = -1; $dy <= 0; $dy++) {
			for ($dx = -2; $dx <= 2; $dx++) {
				for ($dz = -2; $dz <= 2; $dz++) {
					$world->setBlockIdAt($x + $dx, $y + $dy, $z + $dz, BlockIds::SANDSTONE);
				}
			}
		}

		$world->setBlockIdAt($x, $y, $z, BlockIds::WATER);
		$world->setBlockIdAt($x - 1, $y, $z, BlockIds::WATER);
		$world->setBlockIdAt($x + 1, $y, $z, BlockIds::WATER);
		$world->setBlockIdAt($x, $y, $z - 1, BlockIds::WATER);
		$world->setBlockIdAt($x, $y, $z + 1, BlockIds::WATER);

		for ($dx = -2; $dx <= 2; $dx++) {
			for ($dz = -2; $dz <= 2; $dz++) {
				if ($dx === -2 || $dx === 2 || $dz === -2 || $dz === 2) {
					$world->setBlockIdAt($x + $dx, $y + 1, $z + $dz, BlockIds::SANDSTONE);
				}
			}
		}

		$sandstoneSlab = BlockIds::STONE_SLAB;
		$world->setBlockIdAt($x + 2, $y + 1, $z, $sandstoneSlab);
		$world->setBlockIdAt($x - 2, $y + 1, $z, $sandstoneSlab);
		$world->setBlockIdAt($x, $y + 1, $z + 2, $sandstoneSlab);
		$world->setBlockIdAt($x, $y + 1, $z - 2, $sandstoneSlab);
		$world->setBlockDataAt($x + 2, $y + 1, $z, 5);
		$world->setBlockDataAt($x - 2, $y + 1, $z, 5);
		$world->setBlockDataAt($x, $y + 1, $z + 2, 5);
		$world->setBlockDataAt($x, $y + 1, $z - 2, 5);

		for ($dx = -1; $dx <= 1; $dx++) {
			for ($dz = -1; $dz <= 1; $dz++) {
				if ($dx === 0 && $dz === 0) {
					$world->setBlockIdAt($x + $dx, $y + 4, $z + $dz, BlockIds::SANDSTONE);
				} else {
					$world->setBlockIdAt($x + $dx, $y + 4, $z + $dz, $sandstoneSlab);
					$world->setBlockDataAt($x + $dx, $y + 4, $z + $dz, 5);
				}
			}
		}

		for ($dy = 1; $dy <= 3; $dy++) {
			$world->setBlockIdAt($x - 1, $y + $dy, $z - 1, BlockIds::SANDSTONE);
			$world->setBlockIdAt($x - 1, $y + $dy, $z + 1, BlockIds::SANDSTONE);
			$world->setBlockIdAt($x + 1, $y + $dy, $z - 1, BlockIds::SANDSTONE);
			$world->setBlockIdAt($x + 1, $y + $dy, $z + 1, BlockIds::SANDSTONE);
		}
	}

	private function getHighestWorkableBlock(ChunkManager $level, int $x, int $z, Chunk $chunk) : int {
		$y = $chunk->getHighestBlockAt($x & 0x0f, $z & 0x0f);
		$id = $level->getBlockIdAt($x, $y, $z);

		while ($y > 0 && ($id === BlockIds::AIR || $id === BlockIds::SAND)) {
			$y--;
			$id = $level->getBlockIdAt($x, $y, $z);
		}

		return $y + 1;
	}
}
