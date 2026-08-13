<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld\tree;

use pocketmine\block\Block;
use pocketmine\block\Solid;
use pocketmine\level\ChunkManager;
use pocketmine\utils\Random;
use function abs;
use function intdiv;

class MegaPineTree extends MegaRedwoodTree{

	public function __construct(Random $random){
		parent::__construct($random);
		$this->setLeavesHeight($random->nextBoundedInt(5) + 3);
	}

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		$generated = parent::generate($world, $random, $source_x, $source_y, $source_z);
		if($generated){
			$this->generatePodzol($source_x, $source_y, $source_z, $world, $random);
		}
		return $generated;
	}

	protected function generateDirtBelowTrunk(int $block_x, int $block_y, int $block_z){
		// SELF, SOUTH, EAST, SOUTH EAST
		$world->setBlockIdAt($block_x, $block_y - 1, $block_z, Block::PODZOL);
		$world->setBlockIdAt($block_x, $block_y - 1, $block_z + 1, Block::PODZOL);
		$world->setBlockIdAt($block_x + 1, $block_y - 1, $block_z, Block::PODZOL);
		$world->setBlockIdAt($block_x + 1, $block_y - 1, $block_z + 1, Block::PODZOL);
	}

	private function generatePodzol(int $source_x, int $source_y, int $source_z, ChunkManager $world, Random $random){
		$this->generatePodzolPatch($source_x - 1, $source_y, $source_z - 1, $world);
		$this->generatePodzolPatch($source_x + 2, $source_y, $source_z - 1, $world);
		$this->generatePodzolPatch($source_x - 1, $source_y, $source_z + 2, $world);
		$this->generatePodzolPatch($source_x + 2, $source_y, $source_z + 2, $world);
		for($i = 0; $i < 5; ++$i){
			$j = $random->nextBoundedInt(64);
			$k = $j % 8;
			$l = intdiv($j, 8);
			if($k === 0 || $k === 7 || $l === 0 || $l === 7){
				$this->generatePodzolPatch($source_x - 3 + $k, $source_y, $source_z - 3 + $l, $world);
			}
		}
	}

	private function generatePodzolPatch(int $source_x, int $source_y, int $source_z, ChunkManager $world){
		for($x = -2; $x <= 2; ++$x){
			for($z = -2; $z <= 2; ++$z){
				if(abs($x) === 2 && abs($z) === 2){
					continue;
				}
				for($y = 2; $y >= -3; --$y){
					$block_id = $world->getBlockIdAt($source_x + $x, $source_y + $y, $source_z + $z);
					if($block_id === Block::GRASS || $block_id === Block::DIRT){
						if(Block::get($world->getBlockIdAt($source_x + $x, $source_y + $y + 1, $source_z + $z)) instanceof Solid){
							$dirt = Block::DIRT;
						}else{
							$dirt = Block::PODZOL;
						}
						$world->setBlockIdAt($source_x + $x, $source_y + $y, $source_z + $z, $dirt);
					}elseif($block_id !== Block::AIR && $source_y + $y < $source_y){
						break;
					}
				}
			}
		}
	}
}
