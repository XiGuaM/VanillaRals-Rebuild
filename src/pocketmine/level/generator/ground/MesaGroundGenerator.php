<?php

declare(strict_types=1);

namespace pocketmine\level\generator\ground;

use pocketmine\block\Block;
use pocketmine\block\Sand;
use pocketmine\block\StainedClay;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\noise\glowstone\SimplexOctaveGenerator;
use pocketmine\utils\Random;
use function abs;
use function array_fill;
use function ceil;
use function cos;
use function count;
use function max;
use function min;
use function round;
use const M_PI;

class MesaGroundGenerator extends GroundGenerator{

	const NORMAL = 0;
	const BRYCE = 1;
	const FOREST = 2;

	/** @var DyeColor[]|null[] */
	private $color_layer;

	private $color_noise = null;
	private $canyon_height_noise = null;
	private $canyon_scale_noise = null;
	private $seed = null;

	public function __construct(private int $type = self::NORMAL){
		parent::__construct(Block::SAND, Block::STAINED_CLAY, Sand::RED, StainedClay::CLAY_ORANGE);
	}

	private function initialize(int $seed){
		if($seed !== $this->seed || $this->color_noise === null || $this->canyon_scale_noise === null || $this->canyon_height_noise === null){
			$random = new Random($seed);
			$this->color_noise = SimplexOctaveGenerator::fromRandomAndOctaves($random, 1, 0, 0, 0);
			$this->color_noise->setScale(1 / 512.0);
			$this->initializeColorLayers($random);

			$this->canyon_height_noise = SimplexOctaveGenerator::fromRandomAndOctaves($random, 4, 0, 0, 0);
			$this->canyon_height_noise->setScale(1 / 4.0);
			$this->canyon_scale_noise = SimplexOctaveGenerator::fromRandomAndOctaves($random, 1, 0, 0, 0);
			$this->canyon_scale_noise->setScale(1 / 512.0);
			$this->seed = $seed;
		}
	}

	public function generateTerrainColumn(ChunkManager $world, Random $random, int $x, int $z, int $biome, float $surface_noise){
		$this->initialize($random->getSeed());
		$sea_level = 64;

		$top_mat = $this->top_material;
		$ground_mat = $this->ground_material;

		$surface_height = max((int) ($surface_noise / 3.0 + 3.0 + $random->nextFloat() * 0.25), 1);
		$colored = cos($surface_noise / 3.0 * M_PI) <= 0;
		$bryce_canyon_height = 0.0;
		if($this->type === self::BRYCE){
			$noise_x = ($x & 0xFFFFFFF0) + ($z & 0xF);
			$noise_z = ($z & 0xFFFFFFF0) + ($x & 0xF);
			$noise_canyon_height = min(abs($surface_noise), $this->canyon_height_noise->noise($noise_x, $noise_z, 0, 0.5, 2.0, false));
			if($noise_canyon_height > 0){
				$heightScale = abs($this->canyon_scale_noise->noise($noise_x, $noise_z, 0, 0.5, 2.0, false));
				$bryce_canyon_height = ($noise_canyon_height ** 2) * 2.5;
				$max_height = ceil(50 * $heightScale) + 14;
				if($bryce_canyon_height > $max_height){
					$bryce_canyon_height = $max_height;
				}
				$bryce_canyon_height += $sea_level;
			}
		}

		$chunk_x = $x;
		$chunk_z = $z;

		$deep = -1;
		$ground_set = false;

		$grass = Block::GRASS;
		$coarse_dirt = Block::DIRT/*COARSE*/;

		for($y = 255; $y >= 0; --$y){
			if($y < (int) $bryce_canyon_height && $world->getBlockIdAt($x, $y, $z) === Block::AIR){
				$world->setBlockIdAt($x, $y, $z, Block::STONE);
			}
			if($y <= $random->nextBoundedInt(5)){
				$world->setBlockIdAt($x, $y, $z, Block::BEDROCK);
			}else{
				$mat_id = $world->getBlockIdAt($x, $y, $z);
				if($mat_id === Block::AIR){
					$deep = -1;
				}elseif($mat_id === Block::STONE){
					if($deep === -1){
						$ground_set = false;
						if($y >= $sea_level - 5 && $y <= $sea_level){
							$ground_mat = $this->ground_material;
						}

						$deep = $surface_height + max(0, $y - $sea_level - 1);
						if($y >= $sea_level - 2){
							if($this->type === self::FOREST && $y > $sea_level + 22 + ($surface_height << 1)){
								$top_mat = $colored ? $grass : $coarse_dirt;
								$world->setBlockIdAt($x, $y, $z, $top_mat);
							}elseif($y > $sea_level + 2 + $surface_height){
								$color = $this->color_layer[($y + (int) round(
										$this->color_noise->noise($chunk_x, $chunk_z, 0, 0.5, 2.0, false) * 2.0))
								% count($this->color_layer)];
								$this->setColoredGroundLayer($world, $x, $y, $z, $y < $sea_level || $y > 128 ? StainedClay::CLAY_ORANGE : ($colored ? $color : null));
							}else{
								$world->setBlockIdAt($x, $y, $z, $this->top_material);
								$world->setBlockDataAt($x, $y, $z, $this->top_data);
								$ground_set = true;
							}
						}else{
							$world->setBlockIdAt($x, $y, $z, $ground_mat);
							$world->setBlockDataAt($x, $y, $z, $this->ground_data);
						}
					}elseif($deep > 0){
						--$deep;
						if($ground_set){
							$world->setBlockIdAt($x, $y, $z, $this->ground_material);
							$world->setBlockDataAt($x, $y, $z, $this->ground_data);
						}else{
							$color = $this->color_layer[($y + (int) round(
									$this->color_noise->noise($chunk_x, $chunk_z, 0, 0.5, 2.0, false) * 2.0))
							% count($this->color_layer)];
							$this->setColoredGroundLayer($world, $x, $y, $z, $color);
						}
					}
				}
			}
		}
	}

	private function setColoredGroundLayer(ChunkManager $world, int $x, int $y, int $z, $color){
		$world->setBlockIdAt($x, $y, $z, $color != null ? Block::STAINED_CLAY : Block::HARDENED_CLAY);
		if($color !== null)$world->setBlockDataAt($x, $y, $z, $color);
	}

	private function setRandomLayerColor(Random $random, int $min_layer_count, int $min_layer_height, int $color){
		for($i = 0; $i < $random->nextBoundedInt(4) + $min_layer_count; ++$i){
			$j = $random->nextBoundedInt(count($this->color_layer));
			$k = 0;
			while($k < $random->nextBoundedInt(3) + $min_layer_height && $j < count($this->color_layer)){
				$this->color_layer[$j++] = $color;
				++$k;
			}
		}
	}

	private function initializeColorLayers(Random $random){
		$this->color_layer = array_fill(0, 64, null); // null = hard clay, other values are stained clay
		$i = 0;
		while($i < count($this->color_layer)){
			$i += $random->nextBoundedInt(5) + 1;
			if($i < count($this->color_layer)){
				$this->color_layer[$i++] = StainedClay::CLAY_ORANGE;
			}
		}
		$this->setRandomLayerColor($random, 2, 1, StainedClay::CLAY_YELLOW);
		$this->setRandomLayerColor($random, 2, 2, StainedClay::CLAY_BROWN);
		$this->setRandomLayerColor($random, 2, 1, StainedClay::CLAY_RED);
		$j = 0;
		for($i = 0; $i < $random->nextBoundedInt(3) + 3; ++$i){
			$j += $random->nextBoundedInt(16) + 4;
			if($j >= count($this->color_layer)){
				break;
			}
			if(($random->nextBoundedInt(2) === 0) || (($j < count($this->color_layer) - 1) && ($random->nextBoundedInt(2) === 0))){
				$this->color_layer[$j - 1] = StainedClay::CLAY_LIGHT_GRAY;
			}else{
				$this->color_layer[$j] = StainedClay::CLAY_WHITE;
			}
		}
	}
}
