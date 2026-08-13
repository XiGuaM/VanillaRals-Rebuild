<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld\tree;

use pocketmine\block\Block;
use pocketmine\block\Leaves;
use pocketmine\block\Leaves2;
use pocketmine\block\Wood2;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use function abs;
use function cos;
use function sin;
use const M_PI;

class DarkOakTree extends GenericTree{

	public function __construct(Random $random){
		parent::__construct($random);
		$this->setOverridables(
			Block::AIR,
			Block::LEAVES,
			Block::LEAVES2,
			Block::GRASS,
			Block::DIRT,
			Block::WOOD,
			Block::WOOD2,
			Block::SAPLING,
			Block::VINES
		);

		$this->setHeight($random->nextBoundedInt(2) + $random->nextBoundedInt(3) + 6);
		$this->setType(Block::WOOD2, Block::LEAVES2, Wood2::DARK_OAK, Leaves2::DARK_OAK);
	}

	public function canPlaceOn(int $id) : bool{
		return $id === Block::GRASS || $id === Block::DIRT;
	}

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		if($this->cannotGenerateAt($source_x, $source_y, $source_z, $world)){
			return false;
		}

		$d = $random->nextFloat() * M_PI * 2.0; // random direction
		$dx = (int) (cos($d) + 1.5) - 1;
		$dz = (int) (sin($d) + 1.5) - 1;
		if(abs($dx) > 0 && abs($dz) > 0){ // reduce possible directions to NESW
			if($random->nextBoolean()){
				$dx = 0;
			}else{
				$dz = 0;
			}
		}
		$twist_height = $this->height - $random->nextBoundedInt(4);
		$twist_count = $random->nextBoundedInt(3);
		$center_x = $source_x;
		$center_z = $source_z;
		$trunk_top_y = 0;

		// generates the trunk
		for($y = 0; $y < $this->height; ++$y){

			// trunk twists
			if($twist_count > 0 && $y >= $twist_height){
				$center_x += $dx;
				$center_z += $dz;
				--$twist_count;
			}

			$material = $world->getBlockIdAt($center_x, $source_y + $y, $center_z);
			if($material !== Block::AIR && !(Block::get($material) instanceof Leaves)){
				continue;
			}
			$trunk_top_y = $source_y + $y;
			// SELF, SOUTH, EAST, SOUTH EAST
			$world->setBlockIdAt($center_x, $source_y + $y, $center_z, $this->log);
			$world->setBlockIdAt($center_x, $source_y + $y, $center_z + 1, $this->log);
			$world->setBlockIdAt($center_x + 1, $source_y + $y, $center_z, $this->log);
			$world->setBlockIdAt($center_x + 1, $source_y + $y, $center_z + 1, $this->log);
			$world->setBlockDataAt($center_x, $source_y + $y, $center_z, $this->log_type);
			$world->setBlockDataAt($center_x, $source_y + $y, $center_z + 1, $this->log_type);
			$world->setBlockDataAt($center_x + 1, $source_y + $y, $center_z, $this->log_type);
			$world->setBlockDataAt($center_x + 1, $source_y + $y, $center_z + 1, $this->log_type);
		}

		// generates leaves
		for($x = -2; $x <= 0; ++$x){
			for($z = -2; $z <= 0; ++$z){
				if(($x !== -1 || $z !== -2) && ($x > -2 || $z > -1)){
					$this->setLeaves($center_x + $x, $trunk_top_y + 1, $center_z + $z, $world);
					$this->setLeaves(1 + $center_x - $x, $trunk_top_y + 1, $center_z + $z, $world);
					$this->setLeaves($center_x + $x, $trunk_top_y + 1, 1 + $center_z - $z, $world);
					$this->setLeaves(1 + $center_x - $x, $trunk_top_y + 1, 1 + $center_z - $z, $world);
				}
				$this->setLeaves($center_x + $x, $trunk_top_y - 1, $center_z + $z, $world);
				$this->setLeaves(1 + $center_x - $x, $trunk_top_y - 1, $center_z + $z, $world);
				$this->setLeaves($center_x + $x, $trunk_top_y - 1, 1 + $center_z - $z, $world);
				$this->setLeaves(1 + $center_x - $x, $trunk_top_y - 1, 1 + $center_z - $z, $world);
			}
		}

		// finish leaves below the canopy
		for($x = -3; $x <= 4; ++$x){
			for($z = -3; $z <= 4; ++$z){
				if(abs($x) < 3 || abs($z) < 3){
					$this->setLeaves($center_x + $x, $trunk_top_y, $center_z + $z, $world);
				}
			}
		}

		// generates some trunk excrescences
		for($x = -1; $x <= 2; ++$x){
			for($z = -1; $z <= 2; ++$z){
				if(($x !== -1 && $z !== -1 && $x !== 2 && $z !== 2) || $random->nextBoundedInt(3) !== 0){
					continue;
				}
				for($y = 0; $y < $random->nextBoundedInt(3) + 2; ++$y){
					$material = $world->getBlockIdAt($source_x + $x, $trunk_top_y - $y - 1, $source_z + $z);
					if($material === Block::AIR || Block::get($material) instanceof Leaves){
						$world->setBlockIdAt($source_x + $x, $trunk_top_y - $y - 1, $source_z + $z, $this->log);
						$world->setBlockDataAt($source_x + $x, $trunk_top_y - $y - 1, $source_z + $z, $this->log_type);
					}
				}

				// leaves below the canopy
				for($i = -1; $i <= 1; ++$i){
					for($j = -1; $j <= 1; ++$j){
						$this->setLeaves($center_x + $x + $i, $trunk_top_y, $center_z + $z + $j, $world);
					}
				}
				for($i = -2; $i <= 2; ++$i){
					for($j = -2; $j <= 2; ++$j){
						if(abs($i) < 2 || abs($j) < 2){
							$this->setLeaves($center_x + $x + $i, $trunk_top_y - 1, $center_z + $z + $j, $world);
						}
					}
				}
			}
		}

		// 50% chance to have a 4 leaves cap on the center of the canopy
		if($random->nextBoundedInt(2) === 0){
			$this->setLeaves($center_x, $trunk_top_y + 2, $center_z, $world);
			$this->setLeaves($center_x + 1, $trunk_top_y + 2, $center_z, $world);
			$this->setLeaves($center_x + 1, $trunk_top_y + 2, $center_z + 1, $world);
			$this->setLeaves($center_x, $trunk_top_y + 2, $center_z + 1, $world);
		}

		// block below trunk is always dirt (SELF, SOUTH, EAST, SOUTH EAST)
		$dirt = Block::DIRT;
		$world->setBlockIdAt($source_x, $source_y - 1, $source_z, $dirt);
		$world->setBlockIdAt($source_x, $source_y - 1, $source_z + 1, $dirt);
		$world->setBlockIdAt($source_x + 1, $source_y - 1, $source_z, $dirt);
		$world->setBlockIdAt($source_x + 1, $source_y - 1, $source_z + 1, $dirt);
		return true;
	}

	private function setLeaves(int $x, int $y, int $z, ChunkManager $world){
		if($world->getBlockIdAt($x, $y, $z) === Block::AIR){
			$world->setBlockIdAt($x, $y, $z, $this->leaves);
			$world->setBlockDataAt($x, $y, $z, $this->leaves_type);
		}
	}
}
