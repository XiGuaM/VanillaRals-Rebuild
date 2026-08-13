<?php

declare(strict_types=1);

namespace pocketmine\level\generator;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biomegrid\MapLayer;
use pocketmine\level\generator\noise\glowstone\PerlinOctaveGenerator;
use pocketmine\level\generator\noise\glowstone\SimplexNoise;
use pocketmine\level\generator\noise\octaves\TheEndWorldOctaves;
use pocketmine\level\generator\populator\TheEndPopulator;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function abs;
use function max;
use function min;
use function sqrt;

/**
 * @extends VanillaGenerator<TheEndWorldOctaves<PerlinOctaveGenerator, PerlinOctaveGenerator, PerlinOctaveGenerator, PerlinOctaveGenerator, SimplexNoise, SimplexNoise, SimplexNoise>>
 */
class TheEndGenerator extends VanillaGenerator{

	const COORDINATE_SCALE = 684.412;
	const HEIGHT_SCALE = 684.412;
	const DETAIL_NOISE_SCALE_X = 80.0;
	const DETAIL_NOISE_SCALE_Y = 160.0;
	const DETAIL_NOISE_SCALE_Z = 80.0;

	/**
	 * @param int $i 0-2
	 * @param int $j 0-2
	 * @param int $k 0-32
	 */
	private static function densityHash(int $i, int $j, int $k) : int{
		return (($i * 3 + $j) * 33 + $k);
	}

	protected $bedrock_roughness = 5;

	public function init(ChunkManager $level, Random $random){
		$this->biome_grid = MapLayer::initialize($level->getSeed(), Environment::THE_END, $world_type ?? WorldType::NORMAL);
		$this->addPopulators(new TheEndPopulator($this, $random));
		parent::init($level, $random);
	}

	public function getBedrockRoughness() : int{
		return $this->bedrock_roughness;
	}

	public function setBedrockRoughness(int $bedrock_roughness){
		$this->bedrock_roughness = $bedrock_roughness;
	}

	public function getMaxY() : int{
		return 256;
	}

	public function getName(){
		return "The End";
	}

	public function getSpawn(){
		return new Vector3(100.5, 49, 0.5);
	}

	protected function createWorldOctaves(){
		$seed = new Random($this->random->getSeed());

		$roughness = PerlinOctaveGenerator::fromRandomAndOctaves($seed, 16, 3, 33, 3);
		$roughness->x_scale = self::COORDINATE_SCALE;
		$roughness->y_scale = self::HEIGHT_SCALE;
		$roughness->z_scale = self::COORDINATE_SCALE;

		$roughness2 = PerlinOctaveGenerator::fromRandomAndOctaves($seed, 16, 3, 33, 3);
		$roughness2->x_scale = self::COORDINATE_SCALE;
		$roughness2->y_scale = self::HEIGHT_SCALE;
		$roughness2->z_scale = self::COORDINATE_SCALE;

		$detail = PerlinOctaveGenerator::fromRandomAndOctaves($seed, 8, 3, 33, 3);
		$detail->x_scale = self::COORDINATE_SCALE / self::DETAIL_NOISE_SCALE_X;
		$detail->y_scale = 4.277575000000001;
		$detail->z_scale = self::COORDINATE_SCALE / self::DETAIL_NOISE_SCALE_Z;

		$island = new SimplexNoise($seed);

		return new TheEndWorldOctaves($roughness, $roughness2, $detail, $island);
	}

	protected function generateChunkData(ChunkManager $world, int $chunk_x, int $chunk_z, VanillaBiomeGrid $biomes){
		$chunk = $this->generateRawTerrain($world, $chunk_x, $chunk_z);

		/** @var Chunk $chunk */
		$chunk = $world->getChunk($chunk_x, $chunk_z);

		for($x = 0; $x < 16; ++$x){
			for($z = 0; $z < 16; ++$z){
				$id = $biomes->getBiome($x, $z);
				$chunk->setBiomeId($x, $z, $id);
			}
		}

		return $chunk;
	}

	private function generateRawTerrain(ChunkManager $world, int $chunk_x, int $chunk_z) : Chunk{
		$density = $this->generateTerrainDensity($chunk_x, $chunk_z);

		$end_stone = Block::END_STONE;

		/** @var Chunk $chunk */
		$chunk = $world->getChunk($chunk_x, $chunk_z);

		for($i = 0; $i < 2; ++$i){
			for($j = 0; $j < 2; ++$j){
				for($k = 0; $k < 32; ++$k){
					$d1 = $density[self::densityHash($i, $j, $k)];
					$d2 = $density[self::densityHash($i + 1, $j, $k)];
					$d3 = $density[self::densityHash($i, $j + 1, $k)];
					$d4 = $density[self::densityHash($i + 1, $j + 1, $k)];
					$d5 = ($density[self::densityHash($i, $j, $k + 1)] - $d1) * 0.25;
					$d6 = ($density[self::densityHash($i + 1, $j, $k + 1)] - $d2) * 0.25;
					$d7 = ($density[self::densityHash($i, $j + 1, $k + 1)] - $d3) * 0.25;
					$d8 = ($density[self::densityHash($i + 1, $j + 1, $k + 1)] - $d4) * 0.25;

					for($l = 0; $l < 4; ++$l){
						$d9 = $d1;
						$d10 = $d3;

						$y_pos = $l + ($k << 2);
						if($y_pos > 256){
							continue;
						}
						$y_block_pos = $y_pos;

						$d12 = ($d2 - $d1) * 0.125;
						$d13 = ($d4 - $d3) * 0.125;

						for($m = 0; $m < 8; ++$m){
							$dens = $d9;
							$d16 = ($d10 - $d9) * 0.125;

							for($n = 0; $n < 8; ++$n){
								if($dens > 0){
									$chunk->setBlockId($m + ($i << 3), $y_block_pos, $n + ($j << 3), $end_stone);
								}
								$dens += $d16;
							}
							$d9 += $d12;
							$d10 += $d13;
						}
						$d1 += $d5;
						$d3 += $d7;
						$d2 += $d6;
						$d4 += $d8;
					}
				}
			}
		}

		return $chunk;
	}

	private function generateTerrainDensity(int $chunk_x, int $chunk_z) : array{
		$octaves = $this->getWorldOctaves();

		$roughness_noise = $octaves->roughness->getFractalBrownianMotion($chunk_x * 2, 0, $chunk_z * 2, 0.5, 2.0);
		$roughness_noise_2 = $octaves->roughness_2->getFractalBrownianMotion($chunk_x * 2, 0, $chunk_z * 2, 0.5, 2.0);
		$detail_noise = $octaves->detail->getFractalBrownianMotion($chunk_x * 2, 0, $chunk_z * 2, 0.5, 2.0);

		$k_max = $octaves->detail->size_y;

		$index = 0;
		$density = [];

		for($i = 0; $i < 3; ++$i){
			for($j = 0; $j < 3; ++$j){
				$noise_height = $this->getIslandHeight($chunk_x, $chunk_z, $i, $j);

				for($k = 0; $k < $k_max; ++$k){
					$noise_r = $roughness_noise[$index] / 512.0;
					$noise_r_2 = $roughness_noise_2[$index] / 512.0;
					$noise_d = ($detail_noise[$index] / 10.0 + 1.0) / 2.0;

					$dens = $noise_d < 0 ? $noise_r : ($noise_d > 1 ? $noise_r_2 : $noise_r + ($noise_r_2 - $noise_r) * $noise_d);
					$dens = $dens - 8.0 + $noise_height;

					$halfMax = $k_max / 2;
					if($k < 8){
						$lowering = (8 - $k) / 7.0;
						$dens = $dens * (1.0 - $lowering) + $lowering * -30.0;
					}elseif($k > $halfMax - 2){
						$lowering = ($k - ($halfMax - 2)) / 64.0;
						$lowering = max(0.0, min(1.0, $lowering));
						$dens = $dens * (1.0 - $lowering) + $lowering * -3000.0;
					}

					$density[self::densityHash($i, $j, $k)] = $dens;
					++$index;
				}
			}
		}

		return $density;
	}

	public function getIslandHeight(int $chunk_x, int $chunk_z, int $offset_x = 1, int $offset_z = 1) : float{
		$xx = ($chunk_x * 2) + $offset_x;
		$zz = ($chunk_z * 2) + $offset_z;
		$height = (float) (100.0 - sqrt($xx * $xx + $zz * $zz) * 8.0);

		if($height > 80.0) $height = 80.0;
		if($height < -100.0) $height = -100.0;

		$octaves = $this->getWorldOctaves();

		for($cx = -12; $cx <= 12; ++$cx){
			for($cz = -12; $cz <= 12; ++$cz){
				$x = $chunk_x + $cx;
				$z = $chunk_z + $cz;

				if(($x * $x + $z * $z) > 4096 && $octaves->island->noise2D($x, $z) < -0.8999999761581421){
					$xx2 = $offset_x - ($cx * 2);
					$zz2 = $offset_z - ($cz * 2);

					$f3 = ((abs($x) * 3439.0 + abs($z) * 147.0) % 13.0) + 9.0;
					$height2 = (float) (100.0 - sqrt($xx2 * $xx2 + $zz2 * $zz2) * $f3);

					if($height2 > 80.0) $height2 = 80.0;
					if($height2 < -100.0) $height2 = -100.0;
					if($height2 > $height) $height = $height2;
				}
			}
		}

		return $height;
	}

	public static function spawnPlatform(ChunkManager $level, int $x, int $y, int $z){
		for($xx = $x - 2; $xx < $x + 3; ++$xx){
			for($zz = $z - 2; $zz < $z + 3; ++$zz){
				$level->setBlockIdAt($xx, $y - 1, $zz, Block::OBSIDIAN);
				for($yy = $y; $yy < $y + 4; ++$yy){
					$level->setBlockIdAt($xx, $yy, $zz, Block::AIR);
				}
			}
		}
	}
}
