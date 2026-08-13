<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\populator\common\RecursivePopulator;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function cos;
use function floor;
use function max;
use function min;
use function sin;
use const M_PI;

class CavesPopulator extends RecursivePopulator {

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

		$flag2 = false;

		if ($node == -1) {
			$node = (int) ($nodeCount / 2);
			$flag2 = true;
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

			if (!$flag2 && $node == $j && $radius > 1.0 && $nodeCount > 0) {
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

			if ($flag2 || $random->nextBoundedInt(4) != 0) {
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
					$endY = min(248, $endY);
					$startZ = max(0, $startZ);
					$endZ = min(16, $endZ);

					$flag3 = false;

					for ($x1 = $startX; !$flag3 && $x1 < $endX; ++$x1) {
						for ($z1 = $startZ; !$flag3 && $z1 < $endZ; ++$z1) {
							for ($y1 = $endY + 1; !$flag3 && $y1 >= $startY - 1; --$y1) {
								if ($y1 >= 0 && $y1 < 256) {
									$blockId = $chunk->getBlockId($x1, $y1, $z1);

									if ($blockId == Block::STILL_WATER || $blockId == Block::WATER) {
										$flag3 = true;
									}

									if ($y1 != $startY - 1 && $x1 != $startX && $x1 != $endX - 1 &&
										$z1 != $startZ && $z1 != $endZ - 1) {
										$y1 = $startY;
									}
								}
							}
						}
					}

					if (!$flag3) {
						for ($x1 = $startX; $x1 < $endX; ++$x1) {
							$d10 = (($x1 + $chunkX * 16) + 0.5 - $x) / $d2;

							for ($z1 = $startZ; $z1 < $endZ; ++$z1) {
								$d8 = (($z1 + $chunkZ * 16) + 0.5 - $z) / $d2;
								$flag1 = false;

								if ($d10 * $d10 + $d8 * $d8 < 1.0) {
									for ($y1 = $endY; $y1 > $startY; --$y1) {
										$d9 = (($y1 - 1) + 0.5 - $y) / $d3;

										if ($d9 > -0.7 && $d10 * $d10 + $d9 * $d9 + $d8 * $d8 < 1.0) {
											$blockId1 = $chunk->getBlockId($x1, $y1, $z1);
											$blockId2 = $chunk->getBlockId($x1, $y1 + 1, $z1);

											if ($blockId1 == Block::GRASS || $blockId1 == Block::MYCELIUM) {
												$flag1 = true;
											}

											if ($this->canReplaceBlock($blockId1, $blockId2)) {
												if ($y1 - 1 < 10) {
													$chunk->setBlock($x1, $y1, $z1, Block::LAVA);
												} else {
													$chunk->setBlock($x1, $y1, $z1, Block::AIR);

													if ($flag1 && $chunk->getBlockId($x1, $y1 - 1, $z1) == Block::DIRT) {
														$pos = new Vector3($x1 + $chunkX * 16, 0, $z1 + $chunkZ * 16);
														// $biome = $this->world->getBiome($pos->x >> 4, $pos->z >> 4);
														// TODO: 获取顶部方块
														$chunk->setBlock($x1, $y1 - 1, $z1, Block::GRASS);
													}
												}
											}
										}
									}
								}
							}
						}

						if ($flag2) {
							break;
						}
					}
				}
			}
			++$node;
		}
	}

	protected function canReplaceBlock(int $blockId, int $blockIdAbove) : bool {
		if ($blockId == Block::STONE) return true;
		if ($blockId == Block::DIRT) return true;
		if ($blockId == Block::GRASS) return true;
		if ($blockId == Block::HARDENED_CLAY) return true;
		if ($blockId == Block::STAINED_HARDENED_CLAY) return true;
		if ($blockId == Block::SANDSTONE) return true;
		if ($blockId == Block::MYCELIUM) return true;
		if ($blockId == Block::SNOW_LAYER) return true;
		if (($blockId == Block::SAND || $blockId == Block::GRAVEL) && $blockIdAbove != Block::STILL_WATER && $blockIdAbove != Block::WATER) {
			return true;
		}
		return false;
	}

	protected function recursiveGenerate(ChunkManager $world, int $chunkX, int $chunkZ, int $originalX, int $originalZ, Chunk $chunk) {
		$i = $this->rand->nextBoundedInt($this->rand->nextBoundedInt($this->rand->nextBoundedInt(15) + 1) + 1);

		if ($this->rand->nextBoundedInt(7) != 0) {
			$i = 0;
		}

		for ($j = 0; $j < $i; ++$j) {
			$d0 = $chunkX * 16 + $this->rand->nextBoundedInt(16);
			$d1 = $this->rand->nextBoundedInt($this->rand->nextBoundedInt(120) + 8);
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

				if ($this->rand->nextBoundedInt(10) == 0) {
					$f2 *= $this->rand->nextFloat() * $this->rand->nextFloat() * 3.0 + 1.0;
				}

				$this->addTunnel($this->rand->nextLong(), $originalX, $originalZ, $chunk,
					$d0, $d1, $d2, $f2, $f, $f1, 0, 0, 1.0);
			}
		}
	}
}
