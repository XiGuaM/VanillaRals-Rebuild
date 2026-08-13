<?php

declare(strict_types=1);

namespace pocketmine\level\generator\ground;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeClimateManager;
use pocketmine\utils\Random;
use function max;

class GroundGenerator{

	protected $top_material;
	protected $ground_material;
	protected $top_data;
	protected $ground_data;
	protected $bedrock_roughness = 5;

	public function __construct(int $top_material = null, int $ground_material = null, int $top_data = 0, int $ground_data = 0){
		$this->setTopMaterial($top_material ?? Block::GRASS, $top_data);
		$this->setGroundMaterial($ground_material ?? Block::DIRT, $ground_data);
	}

	public function getBedrockRoughness() : int{
		return $this->bedrock_roughness;
	}

	public function setBedrockRoughness(int $bedrock_roughness){
		$this->bedrock_roughness = $bedrock_roughness;
	}

	final protected function setTopMaterial(int $top_material, int $top_data = 0){
		$this->top_material = $top_material;
		$this->top_data = $top_data;
	}

	final protected function setGroundMaterial(int $ground_material, int $ground_data = 0){
		$this->ground_material = $ground_material;
		$this->ground_data = $ground_data;
	}

	/**
	 * Generates a terrain column.
	 *
	 * @param ChunkManager $world         the affected world
	 * @param Random       $random        the PRNG to use
	 * @param int          $x             the chunk X coordinate
	 * @param int          $z             the chunk Z coordinate
	 * @param int          $biome         the biome this column is in
	 * @param float        $surface_noise the amplitude of random variation in surface height
	 */
	public function generateTerrainColumn(ChunkManager $world, Random $random, int $x, int $z, int $biome, float $surface_noise){
		$sea_level = 64;

		$top_mat = $this->top_material;
		$ground_mat = $this->ground_material;
		$ground_mat_id = $this->ground_material;

		$chunk_x = $x;
		$chunk_z = $z;

		$surface_height = max((int) ($surface_noise / 3.0 + 3.0 + $random->nextFloat() * 0.25), 1);
		$deep = -1;

		$air = Block::AIR;
		$stone = Block::STONE;
		$sandstone = Block::SANDSTONE;
		$gravel = Block::GRAVEL;
		$bedrock = Block::BEDROCK;
		$ice = Block::ICE;

		/** @var Chunk $chunk */
		$chunk = $world->getChunk($x >> Chunk::COORD_BIT_SIZE, $z >> Chunk::COORD_BIT_SIZE);
		$block_x = $x & Chunk::COORD_MASK;
		$block_z = $z & Chunk::COORD_MASK;

		for($y = 255; $y >= 0; --$y){
			if($y <= $random->nextBoundedInt($this->bedrock_roughness)){
				$chunk->setBlockId($block_x, $y, $block_z, $bedrock);
			}else{
				$mat = $chunk->getBlockId($block_x, $y, $block_z);
				$mat_id = $mat;
				if($mat_id === Block::AIR){
					$deep = -1;
				}elseif($mat_id === Block::STONE){
					if($deep === -1){
						if($y >= $sea_level - 5 && $y <= $sea_level){
							$top_mat = $this->top_material;
							$ground_mat = $this->ground_material;
							$ground_mat_id = $this->ground_material;
						}

						$deep = $surface_height;
						if($y >= $sea_level - 2){
							$chunk->setBlockId($block_x, $y, $block_z, $top_mat);
						}elseif($y < $sea_level - 8 - $surface_height){
							$top_mat = $air;
							$ground_mat = $stone;
							$ground_mat_id = Block::STONE;
							$chunk->setBlockId($block_x, $y, $block_z, $gravel);
						}else{
							$chunk->setBlockId($block_x, $y, $block_z, $ground_mat);
						}
					}elseif($deep > 0){
						--$deep;
						$chunk->setBlockId($block_x, $y, $block_z, $ground_mat);

						if($deep === 0 && $ground_mat_id === Block::SAND){
							$deep = $random->nextBoundedInt(4) + max(0, $y - $sea_level - 1);
							$ground_mat = $sandstone;
							$ground_mat_id = Block::SANDSTONE;
						}
					}
				}elseif($mat == Block::STILL_WATER && $y === $sea_level - 2 && BiomeClimateManager::isCold($biome, $chunk_x, $y, $chunk_z)){
					$chunk->setBlockId($block_x, $y, $block_z, $ice);
				}
			}
		}
	}
}
