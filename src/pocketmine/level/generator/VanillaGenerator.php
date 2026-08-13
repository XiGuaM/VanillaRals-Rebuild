<?php

declare(strict_types=1);

namespace pocketmine\level\generator;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\noise\octaves\WorldOctaves;
use pocketmine\level\generator\populator\Populator;
use pocketmine\level\Level;
use pocketmine\utils\Random;
use function array_push;
use function count;

/**
 * @template T of WorldOctaves
 */
abstract class VanillaGenerator extends Generator{

	protected $level;
	protected $random;
	protected $biome_grid;

	/** @var T */
	private $octave_cache = null;

	/** @var Populator[] */
	private $populators = [];
	protected $structurePopulators = [];

	public function __construct(private array $settings = [])
	{
	}

	public function init(ChunkManager $level, Random $random){
		$this->level = $level;
		$this->random = $random;
	}

	/**
	 * @return int[]
	 */
	public function getBiomeGridAtLowerRes(int $x, int $z, int $size_x, int $size_z) : array{
		return $this->biome_grid->low_resolution->generateValues($x, $z, $size_x, $size_z);
	}

	/**
	 * @return int[]
	 */
	public function getBiomeGrid(int $x, int $z, int $size_x, int $size_z) : array{
		return $this->biome_grid->high_resolution->generateValues($x, $z, $size_x, $size_z);
	}

	protected function addPopulators(Populator ...$populators){
		array_push($this->populators, ...$populators);
	}

	/**
	 * @return T
	 */
	abstract protected function createWorldOctaves();

	public function generateChunk($chunkX, $chunkZ){
		$biomes = new VanillaBiomeGrid();
		$biome_values = $this->biome_grid->high_resolution->generateValues($chunkX * 16, $chunkZ * 16, 16, 16);
		for($i = 0, $biome_values_c = count($biome_values); $i < $biome_values_c; ++$i){
			$biomes->biomes[$i] = $biome_values[$i];
		}

		$this->generateChunkData($this->level, $chunkX, $chunkZ, $biomes);
	}

	abstract protected function generateChunkData(ChunkManager $world, int $chunk_x, int $chunk_z, VanillaBiomeGrid $biomes);

	/**
	 * @return T
	 */
	final protected function getWorldOctaves(){
		return $this->octave_cache ??= $this->createWorldOctaves();
	}

	/**
	 * @return Populator[]
	 */
	public function getDefaultPopulators() : array{
		return $this->populators;
	}

	public function populateChunk($chunkX, $chunkZ){
		/** @var Chunk $chunk */
		$chunk = $this->level->getChunk($chunkX, $chunkZ);
		foreach($this->populators as $populator){
			$populator->populate($this->level, $this->random, $chunkX, $chunkZ, $chunk);
		}
	}

    public function populateStructure(int $chunkX, int $chunkZ){
		$chunk = $this->level->getChunk($chunkX, $chunkZ);
		foreach($this->structurePopulators as $populator){
			$populator->populate($this->level, $this->random, $chunkX, $chunkZ, $chunk);
		}
	}

	public function getMaxY() : int{
		return Level::Y_MAX;
	}

	public function getSettings(){
		return $this->settings;
	}
}
