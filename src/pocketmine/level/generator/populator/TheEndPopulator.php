<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\decorator\theend\ChorusPlantDecorator;
use pocketmine\level\generator\decorator\theend\EndGatewayDecorator;
use pocketmine\level\generator\decorator\theend\EndIslandDecorator;
use pocketmine\level\generator\decorator\theend\EndPodiumDecorator;
use pocketmine\level\generator\decorator\theend\ObsidianPillarDecorator;
use pocketmine\level\generator\object\theend\ObsidianPillar;
use pocketmine\level\generator\TheEndGenerator;
use pocketmine\utils\Random;

class TheEndPopulator implements Populator{

	/** @var Populator[] */
	private $populators = [];

	public function __construct(TheEndGenerator $generator, Random $random){
		$pillars = ObsidianPillar::getPresetPillars($random->getSeed());
		foreach($pillars as $pillar){
			$decorator = new ObsidianPillarDecorator($pillar);
			$decorator->setAmount(1);
			$this->populators[] = $decorator;
		}

		$podiumDecorator = new EndPodiumDecorator(true, true);
		$podiumDecorator->setAmount(1);
		$this->populators[] = $podiumDecorator;

		$islandDecorator = new EndIslandDecorator($generator);
		$islandDecorator->setAmount(1);
		$this->populators[] = $islandDecorator;

		$chorusDecorator = new ChorusPlantDecorator($generator);
		$chorusDecorator->setAmount(1);
		$this->populators[] = $chorusDecorator;

		$gatewayDecorator = new EndGatewayDecorator($generator);
		$gatewayDecorator->setAmount(1);
		$this->populators[] = $gatewayDecorator;
	}

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		foreach($this->populators as $populator){
			$populator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		}
	}
}
