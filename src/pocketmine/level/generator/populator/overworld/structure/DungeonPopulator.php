<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\structure;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;

class DungeonPopulator implements Populator {

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void {
		$sourceX = $chunk_x << 4;
		$sourceZ = $chunk_z << 4;

		for ($chance = 0; $chance < 8; $chance++) {
			$x = $sourceX + $random->nextBoundedInt(16) + 8;
			$y = $random->nextBoundedInt(256);
			$z = $sourceZ + $random->nextBoundedInt(16) + 8;

			$xv = $random->nextBoundedInt(2) + 2;
			$x1 = -$xv - 1;
			$x2 = $xv + 1;

			$zv = $random->nextBoundedInt(2) + 2;
			$z1 = -$zv - 1;
			$z2 = $zv + 1;

			$t = 0;
			$valid = true;

			for ($dx = $x1; $dx <= $x2; $dx++) {
				for ($dy = -1; $dy <= 4; $dy++) {
					for ($dz = $z1; $dz <= $z2; $dz++) {
						$tx = $x + $dx;
						$ty = $y + $dy;
						$tz = $z + $dz;

						$id = $world->getBlockIdAt($tx, $ty, $tz);
						$isSolid = Block::$solid[$id] ?? false;

						if (($dy === -1 || $dy === 4) && !$isSolid) {
							$valid = false;
							break 3;
						}
						if (($dx === $x1 || $dx === $x2 || $dz === $z1 || $dz === $z2) && $dy === 0 && $world->getBlockIdAt($tx, $ty + 1, $tz) === Block::AIR) {
							$t++;
						}
					}
				}
			}

			if (!$valid || $t < 1 || $t > 5) {
				continue;
			}

			for ($dx = $x1; $dx <= $x2; $dx++) {
				for ($dy = 3; $dy >= -1; $dy--) {
					for ($dz = $z1; $dz <= $z2; $dz++) {
						$tx = $x + $dx;
						$ty = $y + $dy;
						$tz = $z + $dz;

						$id = $world->getBlockIdAt($tx, $ty, $tz);

						if ($dx !== $x1 && $dy !== -1 && $dz !== $z1 &&
							$dx !== $x2 && $dy !== 4 && $dz !== $z2) {
							if ($id !== Block::CHEST) {
								$world->setBlockIdAt($tx, $ty, $tz, Block::AIR);
							}
						} elseif ($ty >= 0 && !(Block::$solid[$world->getBlockIdAt($tx, $ty - 1, $tz)] ?? false)) {
							$world->setBlockIdAt($tx, $ty, $tz, Block::AIR);
						} elseif (($isSolid = Block::$solid[$id] ?? false) && $id !== Block::CHEST) {
							if ($dy === -1 && $random->nextBoundedInt(4) !== 0) {
								$world->setBlockIdAt($tx, $ty, $tz, Block::MOSS_STONE);
							} else {
								$world->setBlockIdAt($tx, $ty, $tz, Block::COBBLESTONE);
							}
						}
					}
				}
			}

			$chestPlaced = false;
			for ($xx = 0; $xx < 2; $xx++) {
				for ($zz = 0; $zz < 3; $zz++) {
					$tx = $x + $random->nextBoundedInt($xv * 2 + 1) - $xv;
					$tz = $z + $random->nextBoundedInt($zv * 2 + 1) - $zv;

					if ($world->getBlockIdAt($tx, $y, $tz) === Block::AIR) {
						$n = 0;

						if (Block::$solid[$world->getBlockIdAt($tx - 1, $y, $tz)] ?? false) $n++;
						if (Block::$solid[$world->getBlockIdAt($tx + 1, $y, $tz)] ?? false) $n++;
						if (Block::$solid[$world->getBlockIdAt($tx, $y, $tz - 1)] ?? false) $n++;
						if (Block::$solid[$world->getBlockIdAt($tx, $y, $tz + 1)] ?? false) $n++;

						if ($n === 1) {
							$world->setBlockIdAt($tx, $y, $tz, Block::CHEST);
							$world->setBlockDataAt($tx, $y, $tz, 2);
							$chestPlaced = true;
							break;
						}
					}
				}
				if ($chestPlaced) break;
			}

			$world->setBlockIdAt($x, $y, $z, Block::MONSTER_SPAWNER);
		}
	}
}
