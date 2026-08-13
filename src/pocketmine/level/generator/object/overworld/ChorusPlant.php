<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\TerrainObject;
use pocketmine\utils\Random;
use function abs;

class ChorusPlant extends TerrainObject{

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z, int $maxDistance = null) : bool{
		$level->setBlockIdAt($x, $y, $z, Block::CHORUS_PLANT);
		$this->grow($world, $source_x, $source_y, $source_z, $source_x, $source_y, $source_z, $maxDistance, 0, $random);
	}

	private function canGrow(ChunkManager $level, int $x, int $y, int $z, int $face) : bool{
		if($face !== 0 && $level->getBlockIdAt($x - 1, $y, $z) !== Block::AIR){
			return false;
		}
		if($face !== 1 && $level->getBlockIdAt($x + 1, $y, $z) !== Block::AIR){
			return false;
		}
		if($face !== 2 && $level->getBlockIdAt($x, $y, $z - 1) !== Block::AIR){
			return false;
		}
		if($face !== 3 && $level->getBlockIdAt($x, $y, $z + 1) !== Block::AIR){
			return false;
		}
		return true;
	}

	private function grow(ChunkManager $level, int $targetX, int $targetY, int $targetZ, int $sourceX, int $sourceY, int $sourceZ, int $maxDistance, int $age, Random $random){
		$height = $random->nextBoundedInt(4) + 1;

		if($age === 0){
			++$height;
		}

		for($i = 0; $i < $height; ++$i){
			$y = $targetY + $i + 1;

			if(!$this->canGrow($level, $targetX, $y, $targetZ, -1)){
				return;
			}

			$level->setBlockIdAt($targetX, $y, $targetZ, Block::CHORUS_PLANT);
		}

		$unripe = false;

		if($age < 4){
			$h = $random->nextBoundedInt(4);

			if($age === 0){
				++$h;
			}

			for($i = 0; $i < $h; ++$i){
				$x = $targetX;
				$z = $targetZ;
				$face = $random->nextBoundedInt(4);
				switch($face){
					case 0:
						$x += 1;
						break;
					case 1:
						$x -= 1;
						break;
					case 2:
						$z += 1;
						break;
					case 3:
						$z -= 1;
						break;
				}
				$y = $targetY + $height;

				if(abs($x - $sourceX) < $maxDistance && abs($z - $sourceZ) < $maxDistance &&
					$level->getBlockIdAt($x, $y, $z) === Block::AIR &&
					$level->getBlockIdAt($x, $y - 1, $z) === Block::AIR &&
					$this->canGrow($level, $x, $y, $z, $face)){
					$unripe = true;
					$level->setBlockIdAt($x, $y, $z, Block::CHORUS_PLANT);
					$this->grow($level, $x, $y, $z, $sourceX, $sourceY, $sourceZ, $maxDistance, $age + 1, $random);
				}
			}
		}

		if(!$unripe){
			$level->setBlockIdAt($targetX, $targetY + $height, $targetZ, Block::CHORUS_FLOWER);
			$level->setBlockDataAt($targetX, $targetY + $height, $targetZ, 5);
		}
	}
}
