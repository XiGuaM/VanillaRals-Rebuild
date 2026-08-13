<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\populator\overworld\biome\BiomePopulator;
use pocketmine\level\generator\populator\overworld\biome\BirchForestMountainsPopulator;
use pocketmine\level\generator\populator\overworld\biome\BirchForestPopulator;
use pocketmine\level\generator\populator\overworld\biome\DesertMountainsPopulator;
use pocketmine\level\generator\populator\overworld\biome\DesertPopulator;
use pocketmine\level\generator\populator\overworld\biome\FlowerForestPopulator;
use pocketmine\level\generator\populator\overworld\biome\ForestPopulator;
use pocketmine\level\generator\populator\overworld\biome\IcePlainsPopulator;
use pocketmine\level\generator\populator\overworld\biome\IcePlainsSpikesPopulator;
use pocketmine\level\generator\populator\overworld\biome\JungleEdgePopulator;
use pocketmine\level\generator\populator\overworld\biome\JunglePopulator;
use pocketmine\level\generator\populator\overworld\biome\MegaSpruceTaigaPopulator;
use pocketmine\level\generator\populator\overworld\biome\MegaTaigaPopulator;
use pocketmine\level\generator\populator\overworld\biome\PlainsPopulator;
use pocketmine\level\generator\populator\overworld\biome\RoofedForestPopulator;
use pocketmine\level\generator\populator\overworld\biome\SavannaMountainsPopulator;
use pocketmine\level\generator\populator\overworld\biome\SavannaPopulator;
use pocketmine\level\generator\populator\overworld\biome\SunflowerPlainsPopulator;
use pocketmine\level\generator\populator\overworld\biome\SwamplandPopulator;
use pocketmine\level\generator\populator\overworld\biome\TaigaPopulator;
use pocketmine\utils\Random;
use ReflectionClass;
use function array_key_exists;
use function array_values;

class OverworldPopulator implements Populator{

	/** @var Populator[] */
	private $biome_populators = []; // key = biomeId

	/**
	 * Creates a populator with biome populators for all vanilla overworld biomes.
	 */
	public function __construct(){
		$this->registerBiomePopulator(new BiomePopulator()); // defaults applied to all biomes
		$this->registerBiomePopulator(new PlainsPopulator());
		$this->registerBiomePopulator(new SunflowerPlainsPopulator());
		$this->registerBiomePopulator(new ForestPopulator());
		$this->registerBiomePopulator(new BirchForestPopulator());
		$this->registerBiomePopulator(new BirchForestMountainsPopulator());
		$this->registerBiomePopulator(new RoofedForestPopulator());
		$this->registerBiomePopulator(new FlowerForestPopulator());
		$this->registerBiomePopulator(new DesertPopulator());
		$this->registerBiomePopulator(new DesertMountainsPopulator());
		$this->registerBiomePopulator(new JunglePopulator());
		$this->registerBiomePopulator(new JungleEdgePopulator());
		$this->registerBiomePopulator(new SwamplandPopulator());
		$this->registerBiomePopulator(new TaigaPopulator());
		$this->registerBiomePopulator(new MegaTaigaPopulator());
		$this->registerBiomePopulator(new MegaSpruceTaigaPopulator());
		$this->registerBiomePopulator(new IcePlainsPopulator());
		$this->registerBiomePopulator(new IcePlainsSpikesPopulator());
		$this->registerBiomePopulator(new SavannaPopulator());
		$this->registerBiomePopulator(new SavannaMountainsPopulator());
		/*
		$this->registerBiomePopulator(new ExtremeHillsPopulator());
		$this->registerBiomePopulator(new ExtremeHillsPlusPopulator());
		$this->registerBiomePopulator(new MesaPopulator());
		$this->registerBiomePopulator(new MesaForestPopulator());
		$this->registerBiomePopulator(new MushroomIslandPopulator());
		$this->registerBiomePopulator(new OceanPopulator());
		*/
	}

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk){
		$biome = $chunk->getBiomeId(8, 8);
		if(array_key_exists($biome, $this->biome_populators)){
			$this->biome_populators[$biome]->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		}
	}

	private function registerBiomePopulator(BiomePopulator $populator){
		$biomes = $populator->getBiomes();
		if($biomes === null){
			$biomes = array_values((new ReflectionClass(BiomeIds::class))->getConstants());
		}

		foreach($biomes as $biome){
			$this->biome_populators[$biome] = $populator;
		}
	}
}
