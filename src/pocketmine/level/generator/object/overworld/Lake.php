<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\overworld;

use pocketmine\block\Block;
use pocketmine\block\Liquid;
use pocketmine\block\Solid;
use pocketmine\block\Wood;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeClimateManager;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\object\TerrainObject;
use pocketmine\utils\Random;
use function array_key_exists;

class Lake extends TerrainObject{

	const MAX_DIAMETER = 16.0;
	const MAX_HEIGHT = 8.0;

	/** @var int[] */
	private static $MYCEL_BIOMES;

	public static function init(){
		self::$MYCEL_BIOMES = [];
		foreach([BiomeIds::MUSHROOM_ISLAND, BiomeIds::MUSHROOM_ISLAND_SHORE] as $block_id){
			self::$MYCEL_BIOMES[$block_id] = $block_id;
		}
	}

	public function __construct(private int $type)
	{
	}

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		$succeeded = false;
		$source_y -= (int) self::MAX_HEIGHT / 2;

		$lake_map = [];
		for($n = 0; $n < $random->nextBoundedInt(4) + 4; ++$n){
			$size_x = $random->nextFloat() * 6.0 + 3;
			$size_y = $random->nextFloat() * 4.0 + 2;
			$size_z = $random->nextFloat() * 6.0 + 3;
			$dx = $random->nextFloat() * (self::MAX_DIAMETER - $size_x - 2) + 1 + $size_x / 2.0;
			$dy = $random->nextFloat() * (self::MAX_HEIGHT - $size_y - 4) + 2 + $size_y / 2.0;
			$dz = $random->nextFloat() * (self::MAX_DIAMETER - $size_z - 2) + 1 + $size_z / 2.0;
			for($x = 1; $x < (int) self::MAX_DIAMETER - 1; ++$x){
				for($z = 1; $z < (int) self::MAX_DIAMETER - 1; ++$z){
					for($y = 1; $y < (int) self::MAX_HEIGHT - 1; ++$y){
						$nx = ($x - $dx) / ($size_x / 2.0);
						$nx *= $nx;
						$ny = ($y - $dy) / ($size_y / 2.0);
						$ny *= $ny;
						$nz = ($z - $dz) / ($size_z / 2.0);
						$nz *= $nz;
						if($nx + $ny + $nz < 1.0){
							$this->setLakeBlock($lake_map, $x, $y, $z);
							$succeeded = true;
						}
					}
				}
			}
		}

		if(!$this->canPlace($lake_map, $world, $source_x, $source_y, $source_z)){
			return $succeeded;
		}

		/** @var Chunk $chunk */
		$chunk = $world->getChunk($source_x >> Chunk::COORD_BIT_SIZE, $source_z >> Chunk::COORD_BIT_SIZE);
		$biome = $chunk->getBiomeId(($source_x + 8 + (int) self::MAX_DIAMETER / 2) & Chunk::COORD_MASK, ($source_z + 8 + (int) self::MAX_DIAMETER / 2) & Chunk::COORD_MASK);
		$mycel_biome = array_key_exists($biome, self::$MYCEL_BIOMES);

		$max_diameter = (int) self::MAX_DIAMETER;
		for($x = 0; $x < $max_diameter; ++$x){
			for($z = 0; $z < $max_diameter; ++$z){
				for($y = 0; $y < $max_diameter; ++$y){
					if(!$this->isLakeBlock($lake_map, $x, $y, $z)){
						continue;
					}

					$type = $this->type;
					$block = $world->getBlockIdAt($source_x + $x, $source_y + $y, $source_z + $z);
					$block_above = $world->getBlockIdAt($source_x + $x, $source_y + $y + 1, $source_z + $z);
					$block_type = $block;
					if(($block_type === Block::DIRT && Block::get($block_above) instanceof Wood) || Block::get($block) instanceof Wood){
						continue;
					}

					if($y >= (int) (self::MAX_HEIGHT / 2)){
						$type = Block::AIR;
						if(TerrainObject::killWeakBlocksAbove($world, $source_x + $x, $source_y + $y, $source_z + $z)){
							break;
						}

						if(($block_type === Block::ICE || $block_type === Block::PACKED_ICE) && $this->type == Block::STILL_WATER){
							$type = $block;
						}
					}elseif($y === (int) (self::MAX_HEIGHT / 2 - 1)){
						if($type == Block::STILL_WATER && BiomeClimateManager::isCold($chunk->getBiomeId($x & Chunk::COORD_MASK, $z & Chunk::COORD_MASK), $source_x + $x, $y, $source_z + $z)){
							$type = Block::ICE;
						}
					}
					$world->setBlockIdAt($source_x + $x, $source_y + $y, $source_z + $z, $type);
				}
			}
		}

		for($x = 0; $x < (int) self::MAX_DIAMETER; ++$x){
			for($z = 0; $z < (int) self::MAX_DIAMETER; ++$z){
				for($y = (int) self::MAX_HEIGHT / 2; $y < (int) self::MAX_HEIGHT; ++$y){
					if(!$this->isLakeBlock($lake_map, $x, $y, $z)){
						continue;
					}

					$block = $world->getBlockIdAt($source_x + $x, $source_y + $y - 1, $source_z + $z);
					$block_above = Block::get($world->getBlockIdAt($source_x + $x, $source_y + $y, $source_z + $z));
					if($block === Block::DIRT && $block_above->isTransparent() && $block_above->getLightLevel() > 0){
						$world->setBlockIdAt($source_x + $x, $source_y + $y - 1, $source_z + $z, $mycel_biome ? Block::MYCELIUM : Block::GRASS);
					}
				}
			}
		}
		return $succeeded;
	}

	/**
	 * @param int[] $lake_map
	 */
	private function canPlace(array $lake_map, ChunkManager $world, int $sourceX, int $sourceY, int $sourceZ) : bool{
		for($x = 0; $x < self::MAX_DIAMETER; ++$x){
			for($z = 0; $z < self::MAX_DIAMETER; ++$z){
				for($y = 0; $y < self::MAX_HEIGHT; ++$y){
					if($this->isLakeBlock($lake_map, $x, $y, $z)
						|| ((($x >= (self::MAX_DIAMETER - 1)) || !$this->isLakeBlock($lake_map, $x + 1, $y, $z))
							&& (($x <= 0) || !$this->isLakeBlock($lake_map, $x - 1, $y, $z))
							&& (($z >= (self::MAX_DIAMETER - 1)) || !$this->isLakeBlock($lake_map, $x, $y, $z + 1))
							&& (($z <= 0) || !$this->isLakeBlock($lake_map, $x, $y, $z - 1))
							&& (($z >= (self::MAX_HEIGHT - 1)) || !$this->isLakeBlock($lake_map, $x, $y + 1, $z))
							&& (($z <= 0) || !$this->isLakeBlock($lake_map, $x, $y - 1, $z)))){
						continue;
					}
					$block = Block::get($world->getBlockIdAt($sourceX + $x, $sourceY + $y, $sourceZ + $z));
					if($y >= self::MAX_HEIGHT / 2 && (($block instanceof Liquid) || $block->getId() === Block::ICE)){
						return false; // there's already some liquids above
					}
					if($y < self::MAX_HEIGHT / 2 && !$block instanceof Solid && $block->getId() !== $this->type){
						return false;
						// bottom must be solid and do not overlap with another liquid type
					}
				}
			}
		}
		return true;
	}

	/**
	 * @param int[] $lake_map
	 */
	private function isLakeBlock(array $lake_map, int $x, int $y, int $z) : bool{
		return ($lake_map[($x * (int) self::MAX_DIAMETER + $z) * (int) self::MAX_HEIGHT + $y] ?? 0) !== 0;
	}

	/**
	 * @param int[] $lake_map
	 */
	private function setLakeBlock(array &$lake_map, int $x, int $y, int $z){
		$lake_map[($x * (int) self::MAX_DIAMETER + $z) * (int) self::MAX_HEIGHT + $y] = 1;
	}
}
Lake::init();
