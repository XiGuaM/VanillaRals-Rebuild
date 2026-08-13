<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\nether\FireDecorator;
use pocketmine\level\generator\decorator\nether\GlowstoneDecorator;
use pocketmine\level\generator\decorator\nether\MushroomDecorator;
use pocketmine\level\generator\populator\nether\OrePopulator;
use pocketmine\level\Level;
use pocketmine\utils\Random;
use function array_push;

class NetherPopulator implements Populator{

	/** @var Populator[] */
	private $in_ground_populators = [];

	/** @var Populator[] */
	private $on_ground_populators = [];

	private $ore_populator;
	private $fire_decorator;
	private $glowstone_decorator_1;
	private $glowstone_decorator_2;
	private $brown_mushroom_decorator;
	private $red_mushroom_decorator;

	public function __construct(int $world_height = Level::Y_MAX){
		$this->ore_populator = new OrePopulator($world_height);
		$this->in_ground_populators[] = $this->ore_populator;

		$this->fire_decorator = new FireDecorator();
		$this->glowstone_decorator_1 = new GlowstoneDecorator(true);
		$this->glowstone_decorator_2 = new GlowstoneDecorator();
		$this->brown_mushroom_decorator = new MushroomDecorator(Block::BROWN_MUSHROOM);
		$this->red_mushroom_decorator = new MushroomDecorator(Block::RED_MUSHROOM);

		array_push($this->on_ground_populators,
			$this->fire_decorator,
			$this->glowstone_decorator_1,
			$this->glowstone_decorator_2,
			$this->fire_decorator,
			$this->brown_mushroom_decorator,
			$this->red_mushroom_decorator
		);

		$this->fire_decorator->setAmount(1);
		$this->glowstone_decorator_1->setAmount(1);
		$this->glowstone_decorator_2->setAmount(1);
		$this->brown_mushroom_decorator->setAmount(1);
		$this->red_mushroom_decorator->setAmount(1);
	}

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$this->populateInGround($world, $random, $chunk_x, $chunk_z, $chunk);
		$this->populateOnGround($world, $random, $chunk_x, $chunk_z, $chunk);
	}

	private function populateInGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		foreach($this->in_ground_populators as $populator){
			$populator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		}
	}

	private function populateOnGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		foreach($this->on_ground_populators as $populator){
			$populator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		}
	}
}
