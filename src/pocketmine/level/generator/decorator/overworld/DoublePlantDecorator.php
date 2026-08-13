<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\overworld;

use pocketmine\block\DoublePlant;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\Decorator;
use pocketmine\level\generator\decorator\overworld\types\DoublePlantDecoration;
use pocketmine\level\generator\object\overworld\DoubleTallPlant;
use pocketmine\utils\Random;

class DoublePlantDecorator extends Decorator{

	/**
	 * @param DoublePlantDecoration[] $decorations
	 * @return DoublePlant|null
	 */
	private static function getRandomDoublePlant(Random $random, array $decorations){
		$totalWeight = 0;
		foreach($decorations as $decoration){
			$totalWeight += $decoration->weight;
		}
		$weight = $random->nextBoundedInt($totalWeight);
		foreach($decorations as $decoration){
			$weight -= $decoration->weight;
			if($weight < 0){
				return $decoration;
			}
		}
		return null;
	}

	/** @var DoublePlantDecoration[] */
	private $doublePlants = [];

	final public function setDoublePlants(DoublePlantDecoration ...$doublePlants){
		$this->doublePlants = $doublePlants;
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$x = $random->nextBoundedInt(16);
		$z = $random->nextBoundedInt(16);
		$source_y = $random->nextBoundedInt($chunk->getHighestBlockAt($x, $z) + 32);

		$species = self::getRandomDoublePlant($random, $this->doublePlants);
		(new DoubleTallPlant($species->block, $species->data))->generate($world, $random, ($chunk_x << Chunk::COORD_BIT_SIZE) + $x, $source_y, ($chunk_z << Chunk::COORD_BIT_SIZE) + $z);
	}
}
