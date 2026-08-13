<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld\structure;

use pocketmine\block\BlockIds;
use pocketmine\entity\Entity;
use pocketmine\item\Item;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\populator\Populator;
use pocketmine\level\generator\structure\overworld\mansion\MansionTemplate;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\tile\Chest;
use pocketmine\tile\Tile;
use pocketmine\utils\Random;

final class WoodlandMansionPopulator implements Populator{
	public const SPACING = 80;
	public const SEPARATION = 20;
	public const SALT = 10387319;
	private $layouts = [];
	private $processed = [];

	public function populate(ChunkManager $world, Random $random, int $chunkX, int $chunkZ, Chunk $chunk) : void{
		$regionX = self::regionCoordinate($chunkX);
		$regionZ = self::regionCoordinate($chunkZ);
		for($rx = $regionX - 1; $rx <= $regionX + 1; ++$rx){
			for($rz = $regionZ - 1; $rz <= $regionZ + 1; ++$rz){
				[$targetX, $targetZ] = self::candidate($world->getSeed(), $rx, $rz);
				if(abs($chunkX - $targetX) > 6 || abs($chunkZ - $targetZ) > 6) continue;
				$key = $targetX . ":" . $targetZ;
				if(isset($this->processed[$key][$chunkX . ":" . $chunkZ])) continue;
				$originChunk = $world->getChunk($targetX, $targetZ, false);
				if($originChunk === null || !$originChunk->isGenerated()) continue;
				$biome = $originChunk->getBiomeId(7, 7);
				if($biome !== BiomeIds::ROOFED_FOREST && $biome !== BiomeIds::ROOFED_FOREST_MUTATED) continue;
				if(!isset($this->layouts[$key])) $this->layouts[$key] = $this->createLayout($world, $targetX, $targetZ);
				$this->placeShell($world, $this->layouts[$key][0][1] - 14, $this->layouts[$key][0][2], $this->layouts[$key][0][3] - 33, $chunkX, $chunkZ);
				foreach($this->layouts[$key] as [$name, $x, $y, $z, $rotation]){
					$markers = MansionTemplate::load($name)->place($world, $x, $y, $z, $rotation, $chunkX, $chunkZ);
					$this->handleMarkers($world, $markers, $random);
				}
				$this->processed[$key][$chunkX . ":" . $chunkZ] = true;
			}
		}
	}

	public static function candidate(int $seed, int $regionX, int $regionZ) : array{
		$random = new Random($regionX * 341873128712 + $regionZ * 132897987541 + $seed + self::SALT);
		$range = self::SPACING - self::SEPARATION;
		$x = $regionX * self::SPACING + intdiv($random->nextBoundedInt($range) + $random->nextBoundedInt($range), 2);
		$z = $regionZ * self::SPACING + intdiv($random->nextBoundedInt($range) + $random->nextBoundedInt($range), 2);
		return [$x, $z];
	}

	private function createLayout(ChunkManager $world, int $chunkX, int $chunkZ) : array{
		$random = new Random($world->getSeed() ^ ($chunkX * 341873128712) ^ ($chunkZ * 132897987541));
		$rotation = 0;
		$originX = ($chunkX << 4) - 24;
		$originZ = ($chunkZ << 4) - 24;
		$height = max(2, min(220, $world->getHighestBlockAt(($chunkX << 4) + 8, ($chunkZ << 4) + 8) + 1));
		$pieces = [["entrance", $originX + 14, $height, $originZ + 33, $rotation]];
		for($floor = 0; $floor < 3; ++$floor){
			$y = $height + $floor * 8 + ($floor === 2 ? 3 : 0);
			for($gx = 1; $gx < 6; ++$gx){
				for($gz = 1; $gz < 6; ++$gz){
					if($floor === 2 && ($gx < 2 || $gx > 4 || $gz < 2 || $gz > 4)) continue;
					$x = $originX + $gx * 7;
					$z = $originZ + $gz * 7;
					if($gx === 3 || $gz === 3){
						$pieces[] = ["corridor_floor", $x, $y, $z, $rotation];
					}else{
						$room = $floor === 0 ? "1x1_a" . (1 + $random->nextBoundedInt(5)) : "1x1_b" . (1 + $random->nextBoundedInt(5));
						$pieces[] = [$room, $x, $y, $z, ($rotation + $random->nextBoundedInt(4)) & 3];
					}
				}
			}
		}
		return $pieces;
	}

	private function placeShell(ChunkManager $world, int $originX, int $height, int $originZ, int $chunkX, int $chunkZ) : void{
		$minX = max($originX, $chunkX << 4);
		$maxX = min($originX + 48, ($chunkX << 4) + 15);
		$minZ = max($originZ, $chunkZ << 4);
		$maxZ = min($originZ + 48, ($chunkZ << 4) + 15);
		if($minX > $maxX || $minZ > $maxZ) return;
		for($x = $minX; $x <= $maxX; ++$x){
			for($z = $minZ; $z <= $maxZ; ++$z){
				for($y = $height - 1; $y > 1 && in_array($world->getBlockIdAt($x, $y, $z), [BlockIds::AIR, BlockIds::WATER, BlockIds::STILL_WATER], true); --$y){
					$world->setBlockIdAt($x, $y, $z, BlockIds::COBBLESTONE);
					$world->setBlockDataAt($x, $y, $z, 0);
				}
				foreach([$height, $height + 8, $height + 19, $height + 30] as $floorY){
					$world->setBlockIdAt($x, $floorY, $z, BlockIds::PLANKS);
					$world->setBlockDataAt($x, $floorY, $z, 5);
				}
				if($x !== $originX && $x !== $originX + 48 && $z !== $originZ && $z !== $originZ + 48) continue;
				for($y = $height + 1; $y < $height + 30; ++$y){
					$window = (($x + $z) & 3) < 2 && (($y - $height) % 8 === 3 || ($y - $height) % 8 === 4);
					$world->setBlockIdAt($x, $y, $z, $window ? BlockIds::GLASS_PANE : BlockIds::PLANKS);
					$world->setBlockDataAt($x, $y, $z, $window ? 0 : 5);
				}
			}
		}
	}

	private function handleMarkers(ChunkManager $world, array $markers, Random $random) : void{
		if(!($world instanceof Level)) return;
		foreach($markers as [$marker, $x, $y, $z]){
			if(str_starts_with($marker, "Chest")){
				$world->setBlockIdAt($x, $y, $z, 54);
				$world->setBlockDataAt($x, $y, $z, 2);
				$items = new ListTag("Items", []); $items->setTagType(NBT::TAG_Compound);
				$tile = Tile::createTile(Tile::CHEST, $world, new CompoundTag("", [$items, new StringTag("id", Tile::CHEST), new IntTag("x", $x), new IntTag("y", $y), new IntTag("z", $z)]));
				if($tile instanceof Chest) foreach([[Item::EMERALD,1,4],[Item::GOLD_INGOT,1,5],[Item::IRON_INGOT,1,6],[Item::DIAMOND,1,2],[Item::BREAD,1,4]] as [$id,$min,$max]) if($random->nextBoolean()) $tile->getInventory()->setItem($random->nextBoundedInt(27), Item::get($id, 0, $min + $random->nextBoundedInt($max - $min + 1)));
			}elseif($marker === "Mage" || $marker === "Warrior"){
				$entity = Entity::createEntity($marker === "Mage" ? "Evoker" : "Vindicator", $world, Entity::createBaseNBT(new Vector3($x + 0.5, $y, $z + 0.5)));
				if($entity !== null) $entity->spawnToAll();
				$world->setBlockIdAt($x, $y, $z, 0);
			}
		}
	}

	private static function regionCoordinate(int $chunk) : int{ return (int) floor($chunk / self::SPACING); }
}
