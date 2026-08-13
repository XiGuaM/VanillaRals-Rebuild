<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;
use const PHP_INT_MAX;

abstract class Decorator implements Populator{

	protected $amount = -PHP_INT_MAX;

	final public function setAmount(int $amount){
		$this->amount = $amount;
	}

	abstract public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk);

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		for($i = 0; $i < $this->amount; ++$i){
			$this->decorate($world, $random, $chunk_x, $chunk_z, $chunk);
		}
	}
}
