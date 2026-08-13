<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\theend;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\TerrainObject;
use pocketmine\utils\Random;
use function sqrt;

class EndPodium extends TerrainObject{

	public function generate(ChunkManager $level, Random $random, int $baseX, int $baseY, int $baseZ) : bool{
		$activated = true;
		for($i = -1; $i <= 32; ++$i){
			for($x = -4; $x <= 4; ++$x){
				for($z = -4; $z <= 4; ++$z){
					$dy = $baseY + $i;
					$distance = sqrt($x * $x + $z * $z);

					if($distance <= 3.5){
						if($dy < $baseY){
							if($distance <= 2.5){
								$level->setBlockIdAt($x, $dy, $z, Block::BEDROCK);
							}else{
								$level->setBlockIdAt($x, $dy, $z, Block::END_STONE);
							}
						}elseif($dy > $baseY){
							$level->setBlockIdAt($x, $dy, $z, Block::AIR);
						}elseif($distance > 2.5){
							$level->setBlockIdAt($x, $dy, $z, Block::BEDROCK);
						}elseif($activated){
							$level->setBlockIdAt($x, $dy, $z, Block::END_PORTAL);
						}else{
							$level->setBlockIdAt($x, $dy, $z, Block::AIR);
						}
					}
				}
			}
		}

		for($i = 0; $i < 4; ++$i){
			$level->setBlockIdAt(0, $baseY + $i, 0, Block::BEDROCK);
		}

		$torchY = $baseY + 2;
		$level->setBlockIdAt(1, $torchY, 0, Block::TORCH);
		$level->setBlockDataAt(1, $torchY, 0, 1);
		$level->setBlockIdAt(-1, $torchY, 0, Block::TORCH);
		$level->setBlockDataAt(-1, $torchY, 0, 2);
		$level->setBlockIdAt(0, $torchY, 1, Block::TORCH);
		$level->setBlockDataAt(0, $torchY, 1, 3);
		$level->setBlockIdAt(0, $torchY, -1, Block::TORCH);
		$level->setBlockDataAt(0, $torchY, -1, 4);
		return true;
	}
}
