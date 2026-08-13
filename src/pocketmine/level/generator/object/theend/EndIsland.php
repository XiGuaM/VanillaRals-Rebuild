<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\theend;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\object\TerrainObject;
use pocketmine\utils\Random;
use function ceil;
use function floor;

class EndIsland extends TerrainObject{

	public function generate(ChunkManager $level, Random $random, int $x, int $y, int $z) : bool{
		$x += $random->nextBoundedInt(16) + 8;
		$z += $random->nextBoundedInt(16) + 8;
		$y = 55 + $random->nextBoundedInt(16);

		$f = $random->nextBoundedInt(3) + 4;
		for($i = 0; $f > 0.5; --$i){
			$fFloor = (int) floor($f);
			$fCeil = (int) ceil($f);
			for($j = -$fFloor; $j <= $fCeil; ++$j){
				for($k = -$fFloor; $k <= $fCeil; ++$k){
					if($j * $j + $k * $k <= ($f + 1) * ($f + 1)){
						$level->setBlockIdAt($x + $j, $y + $i, $z + $k, Block::END_STONE);
					}
				}
			}
			$f -= $random->nextBoundedInt(2) + 0.5;
		}
		return true;
	}
}
