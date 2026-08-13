<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\populator\common\RecursivePopulator;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function array_fill;
use function cos;
use function floor;
use function max;
use function min;
use function sin;
use const M_PI;

class RavinePopulator extends RecursivePopulator {

	private $rs = [];

	public function __construct() {
		parent::__construct();
		$this->rs = array_fill(0, 256, 0.0);
	}

	protected function addTunnel(int $seed, int $chunkX, int $chunkZ, Chunk $chunk, float &$x, float &$y, float &$z, float $radius, float $yaw, float $pitch, int $node, int $nodeCount, float $scale) {
		$random = new Random($seed);
		$centerX = $chunkX * 16 + 8;
		$centerZ = $chunkZ * 16 + 8;
		$f = 0.0;
		$f1 = 0.0;

		if ($nodeCount <= 0) {
			$i = $this->range * 16 - 16;
			$nodeCount = $i - $random->nextBoundedInt((int) ($i / 4));
		}

		$flag1 = false;

		if ($node == -1) {
			$node = (int) ($nodeCount / 2);
			$flag1 = true;
		}

		$f2 = 1.0;

		for ($j = 0; $j < 256; ++$j) {
			if ($j == 0 || $random->nextBoundedInt(3) == 0) {
				$f2 = 1.0 + $random->nextFloat() * $random->nextFloat();
			}
			$this->rs[$j] = $f2 * $f2;
		}

		while ($node < $nodeCount) {
			$d9 = 1.5 + sin($node * M_PI / $nodeCount) * $radius;
			$d2 = $d9 * $scale;
			$d9 *= $random->nextFloat() * 0.25 + 0.75;
			$d2 *= $random->nextFloat() * 0.25 + 0.75;
			$f3 = cos($pitch);
			$f4 = sin($pitch);

			$x += cos($yaw) * $f3;
			$y += $f4;
			$z += sin($yaw) * $f3;

			$pitch *= 0.7;
			$pitch += $f1 * 0.05;
			$yaw += $f * 0.05;
			$f1 *= 0.8;
			$f *= 0.5;
			$f1 += ($random->nextFloat() - $random->nextFloat()) * $random->nextFloat() * 2.0;
			$f += ($random->nextFloat() - $random->nextFloat()) * $random->nextFloat() * 4.0;

			if ($flag1 || $random->nextBoundedInt(4) != 0) {
				$d3 = $x - $centerX;
				$d4 = $z - $centerZ;
				$d5 = $nodeCount - $node;
				$d6 = $radius + 2.0 + 16.0;

				if ($d3 * $d3 + $d4 * $d4 - $d5 * $d5 > $d6 * $d6) {
					return;
				}

				if ($x >= $centerX - 16.0 - $d9 * 2.0 &&
					$z >= $centerZ - 16.0 - $d9 * 2.0 &&
					$x <= $centerX + 16.0 + $d9 * 2.0 &&
					$z <= $centerZ + 16.0 + $d9 * 2.0) {

					$startX = (int) floor($x - $d9) - $chunkX * 16 - 1;
					$endX = (int) floor($x + $d9) - $chunkX * 16 + 1;
					$startY = (int) floor($y - $d2) - 1;
					$endY = (int) floor($y + $d2) + 1;
					$startZ = (int) floor($z - $d9) - $chunkZ * 16 - 1;
					$endZ = (int) floor($z + $d9) - $chunkZ * 16 + 1;

					// 边界检查
					$startX = max(0, $startX);
					$endX = min(16, $endX);
					$startY = max(1, $startY);
					$endY = min(248, $endY);
					$startZ = max(0, $startZ);
					$endZ = min(16, $endZ);

					$flag2 = false;

					// 检查是否有水
					for ($x1 = $startX; !$flag2 && $x1 < $endX; ++$x1) {
						for ($z1 = $startZ; !$flag2 && $z1 < $endZ; ++$z1) {
							for ($y1 = $endY + 1; !$flag2 && $y1 >= $startY - 1; --$y1) {
								if ($y1 >= 0 && $y1 < 256) {
									$blockId = $chunk->getBlockId($x1, $y1, $z1);

									if ($blockId == Block::STILL_WATER || $blockId == Block::WATER) {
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
							$d10 = (($x1 + $chunkX * 16) + 0.5 - $x) / $d9;

							for ($z1 = $startZ; $z1 < $endZ; ++$z1) {
								$d7 = (($z1 + $chunkZ * 16) + 0.5 - $z) / $d9;
								$flag = false;

								if ($d10 * $d10 + $d7 * $d7 < 1.0) {
									for ($y1 = $endY; $y1 > $startY; --$y1) {
										$d8 = (($y1 - 1) + 0.5 - $y) / $d2;

										if (($d10 * $d10 + $d7 * $d7) * $this->rs[$y1 - 1] + $d8 * $d8 / 6.0 < 1.0) {
											$blockId = $chunk->getBlockId($x1, $y1, $z1);

											if ($blockId == Block::GRASS) {
												$flag = true;
											}

											if ($blockId == Block::STONE ||
												$blockId == Block::DIRT ||
												$blockId == Block::GRASS) {

												if ($y1 - 1 < 10) {
													$chunk->setBlock($x1, $y1, $z1, Block::STILL_LAVA);
												} else {
													$chunk->setBlock($x1, $y1, $z1, Block::AIR);

													if ($flag && $chunk->getBlockId($x1, $y1 - 1, $z1) == Block::DIRT) {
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
		if ($this->rand->nextBoundedInt(50) == 0) {
			$d0 = $chunkX * 16 + $this->rand->nextBoundedInt(16);
			$d1 = $this->rand->nextBoundedInt($this->rand->nextBoundedInt(40) + 8) + 20;
			$d2 = $chunkZ * 16 + $this->rand->nextBoundedInt(16);
			$k = 1;

			for ($j = 0; $j < $k; ++$j) {
				$f = $this->rand->nextFloat() * 2 * M_PI;
				$f1 = ($this->rand->nextFloat() - 0.5) * 2.0 / 8.0;
				$f2 = ($this->rand->nextFloat() * 2.0 + $this->rand->nextFloat()) * 2.0;

				$this->addTunnel($this->rand->nextLong(), $originalX, $originalZ, $chunk,
					$d0, $d1, $d2, $f2, $f, $f1, 0, 0, 3.0);
			}
		}
	}
}
