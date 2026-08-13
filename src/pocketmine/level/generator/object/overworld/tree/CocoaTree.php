<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld\tree;

use pocketmine\block\Block;
use pocketmine\block\Leaves;
use pocketmine\block\Vine;
use pocketmine\level\ChunkManager;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function count;

class CocoaTree extends JungleTree{

	const COCOA_FACES = [Facing::NORTH, Facing::EAST, Facing::SOUTH, Facing::WEST];

	// basically ages?
	const SIZE_SMALL = 0;
	const SIZE_MEDIUM = 1;
	const SIZE_LARGE = 2;

	const COCOA_SIZE = [self::SIZE_SMALL, self::SIZE_MEDIUM, self::SIZE_LARGE];

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		if(!parent::generate($world, $random, $source_x, $source_y, $source_z)){
			return false;
		}

		// places some vines on the trunk
		$this->addVinesOnTrunk($source_x, $source_y, $source_z, $world, $random);
		// search for air around leaves to grow hanging vines
		$this->addVinesOnLeaves($source_x, $source_y, $source_z, $world, $random);
		// and maybe place some cocoa
		$this->addCocoa($source_x, $source_y, $source_z, $world, $random);
		return true;
	}

	protected function addVinesOnLeaves(int $base_x, int $base_y, int $base_z, ChunkManager $world, Random $random){
		for($y = $base_y - 3 + $this->height; $y <= $base_y + $this->height; ++$y){
			$ny = $y - ($base_y + $this->height);
			$radius = 2 - $ny / 2;
			for($x = $base_x - $radius; $x <= $base_x + $radius; ++$x){
				$ax = (int) $x;
				for($z = $base_z - $radius; $z <= $base_z + $radius; ++$z){
					$az = (int) $z;
					if(Block::get($world->getBlockIdAt($ax, $y, $az)) instanceof Leaves){
						if($random->nextBoundedInt(4) === 0 && $world->getBlockIdAt($ax - 1, $y, $az) === Block::AIR){
							$this->addHangingVine($ax - 1, $y, $az, Vine::EAST, $world);
						}
						if($random->nextBoundedInt(4) === 0 && $world->getBlockIdAt($ax + 1, $y, $az) === Block::AIR){
							$this->addHangingVine($ax + 1, $y, $az, Vine::WEST, $world);
						}
						if($random->nextBoundedInt(4) === 0 && $world->getBlockIdAt($ax, $y, $az - 1) === Block::AIR){
							$this->addHangingVine($ax, $y, $az - 1, Vine::SOUTH, $world);
						}
						if($random->nextBoundedInt(4) === 0 && $world->getBlockIdAt($ax, $y, $az + 1) === Block::AIR){
							$this->addHangingVine($ax, $y, $az + 1, Vine::NORTH, $world);
						}
					}
				}
			}
		}
	}

	private function addVinesOnTrunk(int $trunk_x, int $trunk_y, int $trunk_z, ChunkManager $world, Random $random){
		for($y = 1; $y < $this->height; ++$y){
			if(
				$random->nextBoundedInt(3) !== 0 &&
				$world->getBlockIdAt($trunk_x - 1, $trunk_y + $y, $trunk_z) === Block::AIR
			){
				$world->setBlockIdAt($trunk_x - 1, $trunk_y + $y, $trunk_z, Block::VINES);
				$world->setBlockDataAt($trunk_x - 1, $trunk_y + $y, $trunk_z, Vine::EAST);
			}
			if(
				$random->nextBoundedInt(3) !== 0 &&
				$world->getBlockIdAt($trunk_x + 1, $trunk_y + $y, $trunk_z) === Block::AIR
			){
				$world->setBlockIdAt($trunk_x + 1, $trunk_y + $y, $trunk_z, Block::VINES);
				$world->setBlockDataAt($trunk_x + 1, $trunk_y + $y, $trunk_z, Vine::WEST);
			}
			if(
				$random->nextBoundedInt(3) !== 0 &&
				$world->getBlockIdAt($trunk_x, $trunk_y + $y, $trunk_z - 1) === Block::AIR
			){
				$world->setBlockIdAt($trunk_x, $trunk_y + $y, $trunk_z - 1, Block::VINES);
				$world->setBlockDataAt($trunk_x, $trunk_y + $y, $trunk_z - 1, Vine::SOUTH);
			}
			if(
				$random->nextBoundedInt(3) !== 0 &&
				$world->getBlockIdAt($trunk_x, $trunk_y + $y, $trunk_z + 1) === Block::AIR
			){
				$world->setBlockIdAt($trunk_x, $trunk_y + $y, $trunk_z + 1, Block::VINES);
				$world->setBlockDataAt($trunk_x, $trunk_y + $y, $trunk_z + 1, Vine::NORTH);
			}
		}
	}

	private function addHangingVine(int $x, int $y, int $z, int $face, ChunkManager $world){
		for($i = 0; $i < 5; ++$i){
			if($world->getBlockIdAt($x, $y - $i, $z) !== Block::AIR){
				break;
			}
			$world->setBlockIdAt($x, $y - $i, $z, Block::VINES);
			$world->setBlockDataAt($x, $y - $i, $z, $face);
		}
	}

	private function addCocoa(int $source_x, int $source_y, int $source_z, ChunkManager $world, Random $random){
		if($this->height > 5 && $random->nextBoundedInt(5) === 0){
			for($y = 0; $y < 2; ++$y){
				foreach(self::COCOA_FACES as $cocoa_face){
					if($random->nextBoundedInt(count(self::COCOA_FACES) - $y) === 0){ // higher it is, more chances there is
						$size = self::COCOA_SIZE[$random->nextBoundedInt(count(self::COCOA_SIZE))];
						$block = (new Vector3($source_x, $source_y + $this->height - 5 + $y, $source_z))->getSide($cocoa_face);
						$world->setBlockIdAt($block->x, $block->y, $block->z, Block::COCOA_BLOCK);
						$faces = [
							2 => 0,
							3 => 2,
							4 => 3,
							5 => 1,
						];
						$world->setBlockDataAt($block->x, $block->y, $block->z, ($size << 2) | $faces[$cocoa_face]);
					}
				}
			}
		}
	}
}
