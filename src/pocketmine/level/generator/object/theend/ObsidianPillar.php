<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\theend;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\TerrainObject;
use pocketmine\utils\Random;
use function abs;
use function cos;
use function sin;
use const M_PI;

class ObsidianPillar extends TerrainObject{

	public function __construct(private int $centerX, private int $centerZ, private int $radius, private int $height, private bool $guarded)
	{
	}

	public function getCenterX() : int{
		return $this->centerX;
	}

	public function getCenterZ() : int{
		return $this->centerZ;
	}

	public function getRadius() : int{
		return $this->radius;
	}

	public function getHeight() : int{
		return $this->height;
	}

	public function isGuarded() : bool{
		return $this->guarded;
	}

	public function generate(ChunkManager $level, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		$x = $this->centerX;
		$z = $this->centerZ;
		$height = $this->height;
		$radius = $this->radius;

		for($i = 0; $i < $height; ++$i){
			for($j = -$radius; $j <= $radius; ++$j){
				for($k = -$radius; $k <= $radius; ++$k){
					if($j * $j + $k * $k <= $radius * $radius + 1){
						$level->setBlockIdAt($x + $j, $i, $z + $k, Block::OBSIDIAN);
					}
				}
			}
		}

		if($this->guarded){
			for($i = -2; $i <= 2; ++$i){
				for($j = -2; $j <= 2; ++$j){
					if(abs($i) === 2 || abs($j) === 2){
						for($k = 0; $k < 3; ++$k){
							$level->setBlockIdAt($x + $i, $height + $k, $z + $j, Block::IRON_BARS);
						}
					}
					$level->setBlockIdAt($x + $i, $height + 3, $z + $j, Block::IRON_BARS);
				}
			}
		}

		$level->setBlockIdAt($x, $height, $z, Block::BEDROCK);
		$level->setBlockIdAt($x, $height + 1, $z, Block::FIRE);
		return true;
	}

	public static function getPresetPillars(int $seed) : array{
		$random = new Random($seed);
		$pillars = [];

		for($i = 0; $i < 10; ++$i){
			$pillarType = ($i + $random->nextInt()) % 10;
			$angle = 2 * (-M_PI + (M_PI / 10) * $i);

			$pillars[] = new ObsidianPillar(
				(int) (42 * cos($angle)),
				(int) (42 * sin($angle)),
				2 + (int) ($pillarType / 3),
				76 + $pillarType * 3,
				$pillarType === 1 || $pillarType === 2
			);
		}

		return $pillars;
	}
}
