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
use pocketmine\level\generator\structure\overworld\mansion\MansionGrid;
use pocketmine\level\generator\structure\overworld\mansion\MansionLayout;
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
				foreach($this->layouts[$key] as [$name, $x, $y, $z, $rotation, $mirror]){
					$template = MansionTemplate::load($name);
					if(!$template->intersectsChunk($x, $z, $rotation, $chunkX, $chunkZ, $mirror)) continue;
					$markers = $template->place($world, $x, $y, $z, $rotation, $chunkX, $chunkZ, $mirror);
					$this->handleMarkers($world, $markers, $random);
				}
				$this->placeFoundation($world, $this->layouts[$key], $chunkX, $chunkZ);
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
		$rotation = $random->nextBoundedInt(4);
		$originX = ($chunkX << 4) + 8;
		$originZ = ($chunkZ << 4) + 8;
		$heights = [
			$world->getHighestBlockAt($originX, $originZ),
			$world->getHighestBlockAt($originX + 15, $originZ),
			$world->getHighestBlockAt($originX, $originZ + 15),
			$world->getHighestBlockAt($originX + 15, $originZ + 15)
		];
		$height = max(2, min(220, min($heights) + 1));
		return (new MansionLayout($random))->create($originX, $height, $originZ, $rotation, new MansionGrid($random));
	}

	private function handleMarkers(ChunkManager $world, array $markers, Random $random) : void{
		if(!($world instanceof Level)) return;
		foreach($markers as [$marker, $x, $y, $z, $rotation]){
			if(str_starts_with($marker, "Chest")){
				$world->setBlockIdAt($x, $y, $z, 54);
				$facing = ["ChestNorth" => 2, "Chest" => 2, "ChestSouth" => 3, "ChestWest" => 4, "ChestEast" => 5][$marker] ?? 2;
				// vanilla rotates the chest facing with the piece rotation
				$map = [[], [2 => 5, 3 => 4, 4 => 2, 5 => 3], [2 => 3, 3 => 2, 4 => 5, 5 => 4], [2 => 4, 3 => 5, 4 => 3, 5 => 2]];
				$world->setBlockDataAt($x, $y, $z, $map[$rotation & 3][$facing] ?? $facing);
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

	private function placeFoundation(ChunkManager $world, array $pieces, int $chunkX, int $chunkZ) : void{
		if($pieces === []) return;
		$baseY = min(array_column($pieces, 2));
		// vanilla fills only under columns covered by a piece whose box includes the base level
		$columns = [];
		foreach($pieces as [$name, $x, $y, $z, $rotation, $mirror]){
			if($y !== $baseY) continue;
			[$x0, $z0, $x1, $z1] = MansionTemplate::load($name)->pieceBox($x, $z, $rotation, $mirror);
			for($cx = $x0; $cx <= $x1; ++$cx) for($cz = $z0; $cz <= $z1; ++$cz) $columns[$cx . ":" . $cz] = true;
		}
		for($x = $chunkX << 4; $x < ($chunkX << 4) + 16; ++$x){
			for($z = $chunkZ << 4; $z < ($chunkZ << 4) + 16; ++$z){
				if(!isset($columns[$x . ":" . $z])) continue;
				if($world->getBlockIdAt($x, $baseY, $z) === BlockIds::AIR) continue;
				for($y = $baseY - 1; $y > 1; --$y){
					$id = $world->getBlockIdAt($x, $y, $z);
					if(!in_array($id, [BlockIds::AIR, BlockIds::WATER, BlockIds::STILL_WATER, BlockIds::LAVA, BlockIds::STILL_LAVA], true)) break;
					$world->setBlockIdAt($x, $y, $z, BlockIds::COBBLESTONE);
					$world->setBlockDataAt($x, $y, $z, 0);
				}
			}
		}
	}

	private static function regionCoordinate(int $chunk) : int{ return (int) floor($chunk / self::SPACING); }
}
