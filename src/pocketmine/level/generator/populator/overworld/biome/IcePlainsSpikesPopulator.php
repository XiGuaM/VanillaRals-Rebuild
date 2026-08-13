<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\biome;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\decorator\overworld\IceDecorator;
use pocketmine\utils\Random;

class IcePlainsSpikesPopulator extends IcePlainsPopulator{

	protected $ice_decorator;

	public function __construct(){
		parent::__construct();
		$this->tall_grass_decorator->setAmount(0);
		$this->ice_decorator = new IceDecorator();
	}

	protected function populateOnGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$this->ice_decorator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		parent::populateOnGround($world, $random, $chunk_x, $chunk_z, $chunk);
	}

	public function getBiomes(){
		return [BiomeIds::ICE_PLAINS_SPIKES];
	}
}
