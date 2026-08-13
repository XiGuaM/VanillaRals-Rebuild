<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\nether;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\populator\common\RecursivePopulator;
use pocketmine\utils\Random;
use function cos;
use function floor;
use function max;
use function min;
use function sin;
use const M_PI;

class CavesHellPopulator extends RecursivePopulator {

	protected function addRoom(int $seed, int $chunkX, int $chunkZ, Chunk $chunk, float $x, float $y, float $z) {
		$this->addTunnel($seed, $chunkX, $chunkZ, $chunk, $x, $y, $z, 1.0 + $this->rand->nextFloat() * 6.0, 0.0, 0.0, -1, -1, 0.5);
	}

	protected function addTunnel(int $seed, int $chunkX, int $chunkZ, Chunk $chunk, float &$x, float &$y, float &$z, float $radius, float $yaw, float $pitch, int $node, int $nodeCount, float $scale) {
		$centerX = $chunkX * 16 + 8;
		$centerZ = $chunkZ * 16 + 8;
		$f = 0.0;
		$f1 = 0.0;

		$random = new Random($seed);

		if ($nodeCount <= 0) {
			$i = $this->range * 16 - 16;
			$nodeCount = $i - $random->nextBoundedInt((int) ($i / 4));
		}

		$flag1 = false;

		if ($node == -1) {
			$node = (int) ($nodeCount / 2);
			$flag1 = true;
		}

		$j = $random->nextBoundedInt((int) ($nodeCount / 2)) + (int) ($nodeCount / 4);
		$flag = $random->nextBoundedInt(6) == 0;

		while ($node < $nodeCount) {
			$d2 = 1.5 + sin($node * M_PI / $nodeCount) * $radius;
			$d3 = $d2 * $scale;
			$f2 = cos($pitch);
			$f3 = sin($pitch);

			$x += cos($yaw) * $f2;
			$y += $f3;
			$z += sin($yaw) * $f2;

			if ($flag) {
				$pitch *= 0.92;
			} else {
				$pitch *= 0.7;
			}

			$pitch += $f1 * 0.1;
			$yaw += $f * 0.1;
			$f1 *= 0.9;
			$f *= 0.75;
			$f1 += ($random->nextFloat() - $random->nextFloat()) * $random->nextFloat() * 2.0;
			$f += ($random->nextFloat() - $random->nextFloat()) * $random->nextFloat() * 4.0;

			if (!$flag1 && $node == $j && $radius > 1.0) {
				$this->addTunnel($random->nextLong(), $chunkX, $chunkZ, $chunk,
					$x, $y, $z,
					$random->nextFloat() * 0.5 + 0.5,
					$yaw - M_PI / 2,
					$pitch / 3.0,
					$node, $nodeCount, 1.0);
				$this->addTunnel($random->nextLong(), $chunkX, $chunkZ, $chunk,
					$x, $y, $z,
					$random->nextFloat() * 0.5 + 0.5,
					$yaw + M_PI / 2,
					$pitch / 3.0,
					$node, $nodeCount, 1.0);
				return;
			}

			if ($flag1 || $random->nextBoundedInt(4) != 0) {
				$d4 = $x - $centerX;
				$d5 = $z - $centerZ;
				$d6 = $nodeCount - $node;
				$d7 = $radius + 2.0 + 16.0;

				if ($d4 * $d4 + $d5 * $d5 - $d6 * $d6 > $d7 * $d7) {
					return;
				}

				if ($x >= $centerX - 16.0 - $d2 * 2.0 &&
					$z >= $centerZ - 16.0 - $d2 * 2.0 &&
					$x <= $centerX + 16.0 + $d2 * 2.0 &&
					$z <= $centerZ + 16.0 + $d2 * 2.0) {

					$startX = (int) floor($x - $d2) - $chunkX * 16 - 1;
					$endX = (int) floor($x + $d2) - $chunkX * 16 + 1;
					$startY = (int) floor($y - $d3) - 1;
					$endY = (int) floor($y + $d3) + 1;
					$startZ = (int) floor($z - $d2) - $chunkZ * 16 - 1;
					$endZ = (int) floor($z + $d2) - $chunkZ * 16 + 1;

					$startX = max(0, $startX);
					$endX = min(16, $endX);
					$startY = max(1, $startY);
					$endY = min(120, $endY);
					$startZ = max(0, $startZ);
					$endZ = min(16, $endZ);

					$flag2 = false;

					for ($x1 = $startX; !$flag2 && $x1 < $endX; ++$x1) {
						for ($z1 = $startZ; !$flag2 && $z1 < $endZ; ++$z1) {
							for ($y1 = $endY + 1; !$flag2 && $y1 >= $startY - 1; --$y1) {
								if ($y1 >= 0 && $y1 < 128) {
									$blockId = $chunk->getBlockId($x1, $y1, $z1);

									if ($blockId == Block::STILL_LAVA || $blockId == Block::LAVA) {
										$flag2 = true;
									}

									if ($y1 != $startY - 1 && $x1 != $startX && $x1 != $endX - 1 &&
										$z1 != $startZ && $z1 != $endZ - 1) {
										$y1 = $startY;
									}
								}
							}
						}
					}

					if (!$flag2) {
						for ($x1 = $startX; $x1 < $endX; ++$x1) {
							$d10 = (($x1 + $chunkX * 16) + 0.5 - $x) / $d2;

							for ($z1 = $startZ; $z1 < $endZ; ++$z1) {
								$d8 = (($z1 + $chunkZ * 16) + 0.5 - $z) / $d2;

								for ($y1 = $endY; $y1 > $startY; --$y1) {
									$d9 = (($y1 - 1) + 0.5 - $y) / $d3;

									if ($d9 > -0.7 && $d10 * $d10 + $d9 * $d9 + $d8 * $d8 < 1.0) {
										$blockId = $chunk->getBlockId($x1, $y1, $z1);

										if ($blockId == Block::NETHERRACK ||
											$blockId == Block::DIRT ||
											$blockId == Block::GRASS) {
											$chunk->setBlock($x1, $y1, $z1, Block::AIR);
										}
									}
								}
							}
						}

						if ($flag1) {
							break;
						}
					}
				}
			}
			++$node;
		}
	}

	protected function recursiveGenerate(ChunkManager $world, int $chunkX, int $chunkZ, int $originalX, int $originalZ, Chunk $chunk) {
		$i = $this->rand->nextBoundedInt($this->rand->nextBoundedInt($this->rand->nextBoundedInt(10) + 1) + 1);

		if ($this->rand->nextBoundedInt(5) != 0) {
			$i = 0;
		}

		for ($j = 0; $j < $i; ++$j) {
			$d0 = $chunkX * 16 + $this->rand->nextBoundedInt(16);
			$d1 = $this->rand->nextBoundedInt(128);
			$d2 = $chunkZ * 16 + $this->rand->nextBoundedInt(16);
			$k = 1;

			if ($this->rand->nextBoundedInt(4) == 0) {
				$this->addRoom($this->rand->nextLong(), $originalX, $originalZ, $chunk, $d0, $d1, $d2);
				$k += $this->rand->nextBoundedInt(4);
			}

			for ($l = 0; $l < $k; ++$l) {
				$f = $this->rand->nextFloat() * 2 * M_PI;
				$f1 = ($this->rand->nextFloat() - 0.5) * 2.0 / 8.0;
				$f2 = $this->rand->nextFloat() * 2.0 + $this->rand->nextFloat();

				$this->addTunnel($this->rand->nextLong(), $originalX, $originalZ, $chunk,
					$d0, $d1, $d2, $f2 * 2.0, $f, $f1, 0, 0, 0.5);
			}
		}
	}
}
