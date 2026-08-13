<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld\tree;

use pocketmine\block\Block;
use pocketmine\block\Leaves;
use pocketmine\block\Wood;
use pocketmine\level\ChunkManager;
use pocketmine\level\Level;
use pocketmine\utils\Random;
use function abs;
use function array_key_exists;

class SpruceTree extends GenericTree{

	protected $max_radius;
	protected $leaves_height;
	protected $trunk_height;
	protected $top_offset;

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
			Block::VINES,
			Block::SNOW_LAYER
		);

		$this->setHeight($random->nextBoundedInt(4) + 6);
		$this->setTrunkHeight(1 + $random->nextBoundedInt(2));
		$this->setLeavesHeight($this->height - $this->trunk_height);
		$this->setMaxRadius(2 + $random->nextBoundedInt(2));
		$this->setTopOffset($random->nextBoundedInt(3));
		$this->setType(Block::LOG, Block::LEAVES, Wood::SPRUCE, Leaves::SPRUCE);
	}

	final protected function setTrunkHeight(int $trunk_height){
		$this->trunk_height = $trunk_height;
	}

	final protected function setLeavesHeight(int $leaves_height){
		$this->leaves_height = $leaves_height;
	}

	final protected function setMaxRadius(int $max_radius){
		$this->max_radius = $max_radius;
	}

	final protected function setTopOffset(int $top_offset){
		$this->top_offset = $top_offset;
	}

	public function canPlace(int $base_x, int $base_y, int $base_z, ChunkManager $world) : bool{
		for($y = $base_y; $y <= $base_y + 1 + $this->height; ++$y){
			if($y - $base_y < $this->leaves_height){
				$radius = 0; // radius is 0 for trunk below leaves
			}else{
				$radius = $this->max_radius;
			}
			// check for block collision on horizontal slices
			for($x = $base_x - $radius; $x <= $base_x + $radius; ++$x){
				for($z = $base_z - $radius; $z <= $base_z + $radius; ++$z){
					if($y >= 0 && $y < Level::Y_MAX){
						// we can overlap some blocks around
						$type = $world->getBlockIdAt($x, $y, $z);
						if(!array_key_exists($type, $this->overridables)){
							return false;
						}
					}else{ // $this->height out of range
						return false;
					}
				}
			}
		}
		return true;
	}

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		if($this->cannotGenerateAt($source_x, $source_y + 1, $source_z, $world)){
			return false;
		}

		$world->setBlockIdAt($source_x, $source_y, $source_z, Block::DIRT);

		$radius = $random->nextBoundedInt(2);
		$peak_radius = 1;
		$min_radius = 0;

		for($y = $source_y + $this->height; $y >= $source_y + $this->trunk_height; --$y){
			for($x = $source_x - $radius; $x <= $source_x + $radius; ++$x){
				$x_off = abs($x - $source_x);
				for($z = $source_z - $radius; $z <= $source_z + $radius; ++$z){
					$z_off = abs($z - $source_z);

					if($x_off == $radius && $z_off == $radius && $radius > 0){
						continue;
					}

					$blockId = $world->getBlockIdAt($x, $y, $z);
					if(array_key_exists($blockId, $this->overridables)){
						$world->setBlockIdAt($x, $y, $z, $this->leaves);
						$world->setBlockDataAt($x, $y, $z, $this->leaves_type);
					}
				}
			}

			if($radius >= $peak_radius){
				$radius = $min_radius;
				$min_radius = 1;
				++$peak_radius;
				if($peak_radius > $this->max_radius){
					$peak_radius = $this->max_radius;
				}
			}else{
				++$radius;
			}
		}

		$trunk_top = $this->height - $this->top_offset;
		for($y = 0; $y < $trunk_top; ++$y){
			$blockId = $world->getBlockIdAt($source_x, $source_y + $y, $source_z);
			if(array_key_exists($blockId, $this->overridables)){
				$world->setBlockIdAt($source_x, $source_y + $y, $source_z, $this->log);
				$world->setBlockDataAt($source_x, $source_y + $y, $source_z, $this->log_type);
			}
		}

		return true;
	}
}
