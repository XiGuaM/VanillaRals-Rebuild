<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\overworld;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\level\generator\decorator\overworld\types\TreeDecoration;
use pocketmine\level\generator\object\overworld\tree\GenericTree;
use pocketmine\utils\Random;

class TreeDecorator extends Decorator{

	/**
	 * @param TreeDecoration[] $decorations
	 * @return class-string<GenericTree>|null
	 */
	private static function getRandomTree(Random $random, array $decorations){
		$total_weight = 0;
		foreach($decorations as $decoration){
			$total_weight += $decoration->weight;
		}

		if($total_weight > 0){
			$weight = $random->nextBoundedInt($total_weight);
			foreach($decorations as $decoration){
				$weight -= $decoration->weight;
				if($weight < 0){
					return $decoration->class;
				}
			}
		}

		return null;
	}

	/** @var TreeDecoration[] */
	private $trees = [];

	final public function setTrees(TreeDecoration ...$trees){
		$this->trees = $trees;
	}

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$treeAmount = $this->amount;
		if($random->nextBoundedInt(10) === 0){
			++$treeAmount;
		}

		for($i = 0; $i < $treeAmount; ++$i){
			$this->decorate($world, $random, $chunk_x, $chunk_z, $chunk);
		}
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$x = $random->nextBoundedInt(16);
		$z = $random->nextBoundedInt(16);
		$source_y = $chunk->getHighestBlockAt($x, $z);

		$class = self::getRandomTree($random, $this->trees);
		if($class !== null){
			try{
				/** @var GenericTree $tree */
				$tree = new $class($random);
			}catch(Exception){
				$tree = new GenericTree($random);
			}
			$tree->generate($world, $random, ($chunk_x << Chunk::COORD_BIT_SIZE) + $x, $source_y, ($chunk_z << Chunk::COORD_BIT_SIZE) + $z);
		}
	}
}
