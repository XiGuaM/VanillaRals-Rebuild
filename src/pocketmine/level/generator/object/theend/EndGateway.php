<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\theend;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\TerrainObject;
use pocketmine\utils\Random;
use function abs;

class EndGateway extends TerrainObject{

	public function generate(ChunkManager $level, Random $random, int $baseX, int $baseY, int $baseZ) : bool{
		for($yOffset = -2; $yOffset <= 2; ++$yOffset){
			for($xOffset = -1; $xOffset <= 1; ++$xOffset){
				for($zOffset = -1; $zOffset <= 1; ++$zOffset){
					$x = $baseX + $xOffset;
					$y = $baseY + $yOffset;
					$z = $baseZ + $zOffset;
					$xCenter = $x === $baseX;
					$yCenter = $y === $baseY;
					$zCenter = $z === $baseZ;
					$center = abs($yOffset) === 2;

					if($xCenter && $yCenter && $zCenter){
						$level->setBlockIdAt($x, $y, $z, Block::END_GATEWAY);
					}elseif($yCenter){
						$level->setBlockIdAt($x, $y, $z, Block::AIR);
					}elseif($center && $xCenter && $zCenter){
						$level->setBlockIdAt($x, $y, $z, Block::BEDROCK);
					}elseif(($xCenter || $zCenter) && !$center){
						$level->setBlockIdAt($x, $y, $z, Block::BEDROCK);
					}else{
						$level->setBlockIdAt($x, $y, $z, Block::AIR);
					}
				}
			}
		}
		return true;
	}
}
