<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\mansion;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;

/**
 * Template placer for woodland mansion pieces.
 *
 * Block placement follows vanilla Template#addBlocksToWorld exactly: the template is first
 * mirrored (LEFT_RIGHT flips z, FRONT_BACK flips x), then rotated around the piece origin
 * using the negative-coordinate convention (CLOCKWISE_90: (x,z) -> (-z,x)), and the piece
 * position is the same anchor vanilla uses. Bounding boxes (used for chunk intersection)
 * replicate StructureComponent#setComponentTemplateBox including mirror offsets.
 */
final class MansionTemplate{
	private const STRUCTURE_BLOCK = 252;
	private const WALL_BANNER = 177;
	private static $cache = [];
	private $size;
	private $blocks;
	private $blocksByChunk = [];

	public static function load(string $name) : self{
		if(isset(self::$cache[$name])) return self::$cache[$name];
		$path = \pocketmine\RESOURCE_PATH . "structures/mansion/" . $name . ".nbt";
		$reader = new NBT(NBT::BIG_ENDIAN);
		$reader->readCompressed(file_get_contents($path));
		$root = $reader->getData();
		$size = [];
		foreach($root->getListTag("size") as $tag) $size[] = $tag->getValue();
		$palette = [];
		foreach($root->getListTag("palette") as $state) $palette[] = self::convertState($state);
		$blocks = [];
		foreach($root->getListTag("blocks") as $block){
			$pos = [];
			foreach($block->getListTag("pos") as $tag) $pos[] = $tag->getValue();
			$state = $palette[$block->getInt("state")];
			// structure blocks are data markers in vanilla; they are never placed as blocks
			if($state[0] === self::STRUCTURE_BLOCK) continue;
			$marker = "";
			if($block->hasTag("nbt", CompoundTag::class)) $marker = $block->getCompoundTag("nbt")->getString("metadata", "", true);
			$blocks[] = [$pos[0], $pos[1], $pos[2], $state[0], $state[1], $marker];
		}
		return self::$cache[$name] = new self($size, $blocks);
	}

	private function __construct(array $size, array $blocks){ $this->size = $size; $this->blocks = $blocks; }

	/**
	 * Places all blocks of this template that land in the given chunk.
	 * Returns data markers as [marker, x, y, z, pieceRotation].
	 */
	public function place(ChunkManager $world, int $originX, int $originY, int $originZ, int $rotation, int $chunkX, int $chunkZ, int $mirror = 0) : array{
		$markers = [];
		$key = ($rotation & 3) . ":" . $mirror;
		if(!isset($this->blocksByChunk[$key])){
			$this->blocksByChunk[$key] = [];
			foreach($this->blocks as $block){
				[$localX, $localZ] = self::mirrorPosition($block[0], $block[2], $mirror);
				[$x, $y, $z] = self::rotatePosition($localX, $block[1], $localZ, $rotation);
				$this->blocksByChunk[$key][$x >> 4][$z >> 4][] = [$x, $y, $z, $block[3], $block[4], $block[5]];
			}
		}
		$relativeChunkX = $chunkX - ($originX >> 4);
		$relativeChunkZ = $chunkZ - ($originZ >> 4);
		$candidates = [];
		for($localChunkX = $relativeChunkX - 1; $localChunkX <= $relativeChunkX; ++$localChunkX){
			for($localChunkZ = $relativeChunkZ - 1; $localChunkZ <= $relativeChunkZ; ++$localChunkZ){
				foreach($this->blocksByChunk[$key][$localChunkX][$localChunkZ] ?? [] as $block) $candidates[] = $block;
			}
		}
		foreach($candidates as $block){
			$worldX = $originX + $block[0];
			$worldZ = $originZ + $block[2];
			if(($worldX >> 4) !== $chunkX || ($worldZ >> 4) !== $chunkZ) continue;
			if($block[5] !== ""){
				$markers[] = [$block[5], $worldX, $originY + $block[1], $worldZ, $rotation & 3];
				continue;
			}
			[$id, $meta] = self::mirrorBlock($block[3], $block[4], $mirror);
			[$id, $meta] = self::rotateBlock($id, $meta, $rotation);
			$world->setBlockIdAt($worldX, $originY + $block[1], $worldZ, $id);
			$world->setBlockDataAt($worldX, $originY + $block[1], $worldZ, $meta);
		}
		return $markers;
	}

	public function intersectsChunk(int $originX, int $originZ, int $rotation, int $chunkX, int $chunkZ, int $mirror = 0) : bool{
		[$x0, $z0, $x1, $z1] = self::boundingBox($this->size, $originX, $originZ, $rotation, $mirror);
		return $chunkX >= ($x0 >> 4) && $chunkX <= ($x1 >> 4) && $chunkZ >= ($z0 >> 4) && $chunkZ <= ($z1 >> 4);
	}

	/**
	 * World-space XZ box of this template placed at (originX, originZ) with the given
	 * rotation/mirror, replicating the vanilla component bounding box.
	 * Returns [minX, minZ, maxX, maxZ].
	 */
	public function pieceBox(int $originX, int $originZ, int $rotation, int $mirror = 0) : array{
		return self::boundingBox($this->size, $originX, $originZ, $rotation, $mirror);
	}

	/**
	 * Replicates StructureComponent#setComponentTemplateBox (vanilla 1.12.2) for the
	 * given rotation/mirror. Returns [minX, minZ, maxX, maxZ] world coordinates.
	 */
	private static function boundingBox(array $size, int $originX, int $originZ, int $rotation, int $mirror) : array{
		$w = $size[0];
		$d = $size[2];
		$rw = (($rotation & 1) === 1) ? $d : $w;
		$rd = (($rotation & 1) === 1) ? $w : $d;
		$minX = 0;
		$maxX = $rw;
		$minZ = 0;
		$maxZ = $rd;
		switch($rotation & 3){
			case 1: // CLOCKWISE_90
				$minX -= $rw; $maxX -= $rw;
				break;
			case 2: // CLOCKWISE_180
				$minX -= $rw; $maxX -= $rw;
				$minZ -= $rd; $maxZ -= $rd;
				break;
			case 3: // COUNTERCLOCKWISE_90
				$minZ -= $rd; $maxZ -= $rd;
				break;
		}
		switch($mirror){
			case 2: // FRONT_BACK
				if(($rotation & 3) === 1){ $minZ -= $rd; $maxZ -= $rd; }
				elseif(($rotation & 3) === 2){ $minX += $rw; $maxX += $rw; }
				elseif(($rotation & 3) === 3){ $minZ += $rd; $maxZ += $rd; }
				else{ $minX -= $rw; $maxX -= $rw; }
				break;
			case 1: // LEFT_RIGHT
				if(($rotation & 3) === 1){ $minX += $rw; $maxX += $rw; }
				elseif(($rotation & 3) === 2){ $minZ += $rd; $maxZ += $rd; }
				elseif(($rotation & 3) === 3){ $minX -= $rw; $maxX -= $rw; }
				else{ $minZ -= $rd; $maxZ -= $rd; }
				break;
		}
		return [$originX + $minX, $originZ + $minZ, $originX + $maxX, $originZ + $maxZ];
	}

	/**
	 * Vanilla Template#transformedBlockPos rotation: negative-coordinate convention.
	 * rotation: 0 = NONE, 1 = CLOCKWISE_90, 2 = CLOCKWISE_180, 3 = COUNTERCLOCKWISE_90
	 */
	private static function rotatePosition(int $x, int $y, int $z, int $rotation) : array{
		return match($rotation & 3){
			1 => [-$z, $y, $x],
			2 => [-$x, $y, -$z],
			3 => [$z, $y, -$x],
			default => [$x, $y, $z]
		};
	}

	/**
	 * Vanilla Template#transformedBlockPos mirror: 1 = LEFT_RIGHT (flip z), 2 = FRONT_BACK (flip x)
	 */
	private static function mirrorPosition(int $x, int $z, int $mirror) : array{
		return match($mirror){
			1 => [$x, -$z],
			2 => [-$x, $z],
			default => [$x, $z]
		};
	}

	private static function rotateBlock(int $id, int $meta, int $rotation) : array{
		if($rotation === 0) return [$id, $meta];
		if(in_array($id, [BlockIds::WOOD_STAIRS, BlockIds::COBBLESTONE_STAIRS, BlockIds::STONE_BRICK_STAIRS, BlockIds::SPRUCE_WOOD_STAIRS, BlockIds::BIRCH_WOOD_STAIRS, BlockIds::JUNGLE_WOOD_STAIRS, BlockIds::ACACIA_WOOD_STAIRS, BlockIds::DARK_OAK_WOOD_STAIRS], true)){
			$map = [[0, 1, 2, 3], [2, 3, 1, 0], [1, 0, 3, 2], [3, 2, 0, 1]];
			$meta = $map[$rotation][$meta & 3] | ($meta & 4);
		}elseif(in_array($id, [BlockIds::CHEST, BlockIds::TRAPPED_CHEST, BlockIds::LADDER], true) && $meta >= 2 && $meta <= 5){
			$map = [[], [2 => 5, 3 => 4, 4 => 2, 5 => 3], [2 => 3, 3 => 2, 4 => 5, 5 => 4], [2 => 4, 3 => 5, 4 => 3, 5 => 2]];
			$meta = $map[$rotation][$meta];
		}elseif(in_array($id, [BlockIds::LOG, BlockIds::LOG2], true) && ($rotation & 1) === 1){
			$axis = $meta & 0x0C;
			if($axis === 4) $meta = ($meta & ~0x0C) | 8;
			elseif($axis === 8) $meta = ($meta & ~0x0C) | 4;
		}elseif(in_array($id, [BlockIds::IRON_DOOR_BLOCK, BlockIds::SPRUCE_DOOR_BLOCK, BlockIds::BIRCH_DOOR_BLOCK, BlockIds::JUNGLE_DOOR_BLOCK, BlockIds::ACACIA_DOOR_BLOCK, BlockIds::DARK_OAK_DOOR_BLOCK], true)){
			$meta = self::rotateDoor($meta, $rotation);
		}elseif($id === BlockIds::TORCH && $meta >= 1 && $meta <= 4){
			$map = [1 => [1 => 3, 2 => 4, 3 => 2, 4 => 1], 2 => [1 => 2, 2 => 1, 3 => 4, 4 => 3], 3 => [1 => 4, 2 => 3, 3 => 1, 4 => 2]];
			$meta = $map[$rotation][$meta];
		}elseif($id === BlockIds::VINES){
			$map = [1 => [4 => 8, 8 => 1, 1 => 2, 2 => 4], 2 => [4 => 1, 1 => 4, 8 => 2, 2 => 8], 3 => [4 => 2, 2 => 1, 1 => 8, 8 => 4]];
			$new = 0;
			foreach([1, 2, 4, 8] as $bit) if(($meta & $bit) !== 0) $new |= $map[$rotation][$bit];
			$meta = $new;
		}elseif($id === self::WALL_BANNER || $id === BlockIds::ANVIL || $id === BlockIds::PUMPKIN){
			$facing = $meta & 0x03;
			$facing = ($facing + $rotation) & 3;
			$meta = ($meta & ~0x03) | $facing;
		}elseif($id === BlockIds::LEVER){
			$map = [1 => [1 => 3, 2 => 4, 3 => 2, 4 => 1], 2 => [1 => 2, 2 => 1, 3 => 4, 4 => 3], 3 => [1 => 4, 2 => 3, 3 => 1, 4 => 2]];
			$f = $meta & 0x07;
			if(isset($map[$rotation][$f])) $meta = $map[$rotation][$f] | ($meta & 0x08);
		}elseif(in_array($id, [BlockIds::FENCE_GATE, BlockIds::SPRUCE_FENCE_GATE, BlockIds::BIRCH_FENCE_GATE, BlockIds::JUNGLE_FENCE_GATE, BlockIds::DARK_OAK_FENCE_GATE, BlockIds::ACACIA_FENCE_GATE], true)){
			$meta = ((($meta & 0x03) + $rotation) & 0x03) | ($meta & 0x04);
		}elseif($id === BlockIds::RAIL){
			$map = [1 => [0 => 1, 1 => 0, 2 => 4, 3 => 5, 4 => 3, 5 => 2, 6 => 7, 7 => 8, 8 => 9, 9 => 6], 2 => [2 => 3, 3 => 2, 4 => 5, 5 => 4, 6 => 8, 8 => 6, 7 => 9, 9 => 7], 3 => [0 => 1, 1 => 0, 2 => 5, 3 => 4, 4 => 2, 5 => 3, 6 => 9, 7 => 6, 8 => 7, 9 => 8]];
			if(isset($map[$rotation][$meta])) $meta = $map[$rotation][$meta];
		}
		return [$id, $meta];
	}

	private static function mirrorBlock(int $id, int $meta, int $mirror) : array{
		if($mirror === 0) return [$id, $meta];
		if(in_array($id, [BlockIds::WOOD_STAIRS, BlockIds::COBBLESTONE_STAIRS, BlockIds::STONE_BRICK_STAIRS, BlockIds::SPRUCE_WOOD_STAIRS, BlockIds::BIRCH_WOOD_STAIRS, BlockIds::JUNGLE_WOOD_STAIRS, BlockIds::ACACIA_WOOD_STAIRS, BlockIds::DARK_OAK_WOOD_STAIRS], true)){
			$facing = $meta & 3;
			if($mirror === 1 && ($facing === 2 || $facing === 3)) $facing = $facing === 2 ? 3 : 2;
			if($mirror === 2 && ($facing === 0 || $facing === 1)) $facing = $facing === 0 ? 1 : 0;
			$meta = $facing | ($meta & 4);
		}elseif(in_array($id, [BlockIds::CHEST, BlockIds::TRAPPED_CHEST, BlockIds::LADDER], true)){
			if($mirror === 1 && ($meta === 2 || $meta === 3)) $meta = $meta === 2 ? 3 : 2;
			if($mirror === 2 && ($meta === 4 || $meta === 5)) $meta = $meta === 4 ? 5 : 4;
		}elseif(in_array($id, [BlockIds::IRON_DOOR_BLOCK, BlockIds::SPRUCE_DOOR_BLOCK, BlockIds::BIRCH_DOOR_BLOCK, BlockIds::JUNGLE_DOOR_BLOCK, BlockIds::ACACIA_DOOR_BLOCK, BlockIds::DARK_OAK_DOOR_BLOCK], true)){
			$meta = self::mirrorDoor($meta, $mirror);
		}elseif($id === BlockIds::VINES){
			if($mirror === 1 && (($meta & 4) !== 0 || ($meta & 1) !== 0)){ // north<->south
				$n = ($meta & 4) !== 0;
				$s = ($meta & 1) !== 0;
				$meta = ($meta & ~0x05) | ($n ? 1 : 0) | ($s ? 4 : 0);
			}
			if($mirror === 2 && (($meta & 8) !== 0 || ($meta & 2) !== 0)){ // east<->west
				$e = ($meta & 8) !== 0;
				$w = ($meta & 2) !== 0;
				$meta = ($meta & ~0x0A) | ($e ? 2 : 0) | ($w ? 8 : 0);
			}
		}elseif($id === self::WALL_BANNER || $id === BlockIds::ANVIL){
			$facing = $meta & 0x03;
			if($mirror === 1 && ($facing === 0 || $facing === 2)) $facing = $facing === 0 ? 2 : 0;
			if($mirror === 2 && ($facing === 1 || $facing === 3)) $facing = $facing === 1 ? 3 : 1;
			$meta = ($meta & ~0x03) | $facing;
		}elseif($id === BlockIds::PUMPKIN){
			$facing = $meta & 0x03;
			if($mirror === 1 && ($facing === 1 || $facing === 3)) $facing = $facing === 1 ? 3 : 1;
			if($mirror === 2 && ($facing === 0 || $facing === 2)) $facing = $facing === 0 ? 2 : 0;
			$meta = $facing;
		}elseif($id === BlockIds::LEVER){
			$f = $meta & 0x07;
			if($mirror === 1 && ($f === 3 || $f === 4)) $f = $f === 3 ? 4 : 3;
			if($mirror === 2 && ($f === 1 || $f === 2)) $f = $f === 1 ? 2 : 1;
			$meta = $f | ($meta & 0x08);
		}elseif(in_array($id, [BlockIds::FENCE_GATE, BlockIds::SPRUCE_FENCE_GATE, BlockIds::BIRCH_FENCE_GATE, BlockIds::JUNGLE_FENCE_GATE, BlockIds::DARK_OAK_FENCE_GATE, BlockIds::ACACIA_FENCE_GATE], true)){
			$facing = $meta & 0x03;
			if($mirror === 1 && ($facing === 1 || $facing === 3)) $facing = $facing === 1 ? 3 : 1;
			if($mirror === 2 && ($facing === 0 || $facing === 2)) $facing = $facing === 0 ? 2 : 0;
			$meta = $facing | ($meta & 0x04);
		}elseif($id === BlockIds::RAIL){
			$map = [1 => [2 => 3, 3 => 2, 8 => 7, 7 => 8, 9 => 6, 6 => 9], 2 => [4 => 5, 5 => 4, 8 => 9, 9 => 8, 7 => 6, 6 => 7]];
			if(isset($map[$mirror][$meta])) $meta = $map[$mirror][$meta];
		}
		return [$id, $meta];
	}

	private static function rotateDoor(int $meta, int $rotation) : int{
		// the direction only lives on the lower half in MCPE 1.1
		if(($meta & 0x08) !== 0) return $meta;
		return ((($meta & 0x03) + $rotation) & 0x03) | ($meta & 0x04);
	}

	private static function mirrorDoor(int $meta, int $mirror) : int{
		if(($meta & 0x08) !== 0){ // upper half: the hinge is the only mirrored state
			return $meta ^ 0x01;
		}
		$dir = $meta & 0x03;
		$axisZ = $dir === 0 || $dir === 2; // south/north
		if(($mirror === 1 && $axisZ) || ($mirror === 2 && !$axisZ)){
			$dir = ($dir + 2) & 3;
		}
		return $dir | ($meta & 0x04);
	}

	private static function convertState(CompoundTag $state) : array{
		$name = $state->getString("Name");
		$name = substr($name, strpos($name, ":") + 1);
		$props = [];
		if($state->hasTag("Properties", CompoundTag::class)) foreach($state->getCompoundTag("Properties") as $key => $tag) $props[$key] = $tag->getValue();
		$idMap = ["air" => 0, "stone" => 1, "dirt" => 3, "cobblestone" => 4, "planks" => 5, "sapling" => 6, "water" => 9, "lava" => 11, "log" => 17, "glass" => 20, "lapis_block" => 22, "bed" => 26, "web" => 30, "wool" => 35, "brown_mushroom" => 39, "red_mushroom" => 40, "double_stone_slab" => 43, "stone_slab" => 44, "tnt" => 46, "bookshelf" => 47, "obsidian" => 49, "torch" => 50, "mob_spawner" => 52, "oak_stairs" => 53, "chest" => 54, "redstone_wire" => 55, "diamond_block" => 57, "crafting_table" => 58, "wheat" => 59, "farmland" => 60, "ladder" => 65, "rail" => 66, "stone_stairs" => 67, "lever" => 69, "iron_door" => 71, "fence" => 85, "pumpkin" => 86, "monster_egg" => 97, "stonebrick" => 98, "iron_bars" => 101, "glass_pane" => 102, "melon_block" => 103, "pumpkin_stem" => 104, "melon_stem" => 105, "vine" => 106, "waterlily" => 111, "cauldron" => 118, "cobblestone_wall" => 139, "flower_pot" => 140, "anvil" => 145, "trapped_chest" => 146, "wooden_slab" => 158, "stained_hardened_clay" => 159, "stained_glass_pane" => 160, "leaves2" => 161, "log2" => 162, "dark_oak_stairs" => 164, "wall_banner" => self::WALL_BANNER, "dark_oak_fence_gate" => 186, "dark_oak_door" => 197, "structure_block" => self::STRUCTURE_BLOCK, "birch_stairs" => 135, "birch_fence" => 85, "dark_oak_fence" => 85, "carpet" => 171];
		$id = $idMap[$name] ?? BlockIds::AIR;
		$meta = 0;
		if($name === "planks") $meta = self::woodMeta($props["variant"] ?? "oak");
		elseif($name === "fence" || $name === "birch_fence" || $name === "dark_oak_fence") $meta = self::woodMeta($props["variant"] ?? "oak");
		elseif($name === "log") $meta = self::woodMeta($props["variant"] ?? "oak") | self::axisMeta($props["axis"] ?? "y");
		elseif($name === "log2") $meta = (($props["variant"] ?? "acacia") === "dark_oak" ? 1 : 0) | self::axisMeta($props["axis"] ?? "y");
		elseif($name === "stone") $meta = ["stone" => 0, "granite" => 1, "polished_granite" => 2, "diorite" => 3, "polished_diorite" => 4, "andesite" => 5, "polished_andesite" => 6][$props["variant"] ?? "stone"] ?? 0;
		elseif($name === "dirt") $meta = ($props["variant"] ?? "dirt") === "coarse_dirt" ? 1 : 0;
		elseif($name === "sapling") $meta = self::woodMeta($props["type"] ?? "oak");
		elseif($name === "leaves2") $meta = (($props["variant"] ?? "acacia") === "dark_oak" ? 1 : 0) | (($props["decayable"] ?? "true") === "false" ? 4 : 0) | (($props["check_decay"] ?? "false") === "true" ? 8 : 0);
		elseif($name === "monster_egg") $meta = ["stone" => 0, "cobblestone" => 1, "stone_brick" => 2, "mossy_stone_brick" => 3, "cracked_stone_brick" => 4, "chiseled_stone_brick" => 5][$props["variant"] ?? "stone"] ?? 0;
		elseif($name === "stonebrick") $meta = ["stonebrick" => 0, "mossy_stonebrick" => 1, "cracked_stonebrick" => 2, "chiseled_stonebrick" => 3][$props["variant"] ?? "stonebrick"] ?? 0;
		elseif($name === "stone_slab") $meta = self::slabMeta($props["variant"] ?? "stone") | (($props["half"] ?? "bottom") === "top" ? 8 : 0);
		elseif($name === "double_stone_slab") $meta = self::slabMeta($props["variant"] ?? "stone");
		elseif($name === "wooden_slab") $meta = self::woodMeta($props["variant"] ?? "oak") | (($props["half"] ?? "bottom") === "top" ? 8 : 0);
		elseif($name === "cobblestone_wall") $meta = ($props["variant"] ?? "cobblestone") === "mossy_cobblestone" ? 1 : 0;
		elseif(isset($props["color"])) $meta = self::colorMeta($props["color"]);
		elseif(str_ends_with($name, "stairs")) $meta = self::stairMeta($props);
		elseif($name === "chest" || $name === "trapped_chest" || $name === "ladder") $meta = ["north" => 2, "south" => 3, "west" => 4, "east" => 5][$props["facing"] ?? "north"];
		elseif($name === "torch") $meta = ["east" => 1, "west" => 2, "south" => 3, "north" => 4, "up" => 5][$props["facing"] ?? "up"];
		elseif($name === "vine") foreach(["south" => 1, "west" => 2, "north" => 4, "east" => 8] as $face => $bit) if(($props[$face] ?? "false") === "true") $meta |= $bit;
		elseif($name === "iron_door" || $name === "dark_oak_door") $meta = self::doorMeta($props);
		elseif($name === "lever") $meta = ["east" => 2, "west" => 1, "south" => 4, "north" => 3][$props["facing"] ?? "north"] ?? 0;
		elseif($name === "dark_oak_fence_gate") $meta = ["north" => 1, "south" => 3, "east" => 2, "west" => 0][$props["facing"] ?? "north"] ?? 0;
		elseif($name === "wall_banner") $meta = ["south" => 0, "west" => 1, "north" => 2, "east" => 3][$props["facing"] ?? "north"] ?? 0;
		elseif($name === "anvil") $meta = ["0" => 0, "1" => 4, "2" => 8][$props["damage"] ?? "0"] | ["south" => 0, "west" => 1, "north" => 2, "east" => 3][$props["facing"] ?? "north"];
		elseif($name === "pumpkin") $meta = ["east" => 0, "south" => 1, "west" => 2, "north" => 3][$props["facing"] ?? "south"] ?? 0;
		elseif($name === "rail") $meta = ["east_west" => 0, "north_south" => 1, "ascending_north" => 2, "ascending_south" => 3, "ascending_east" => 4, "ascending_west" => 5, "south_west" => 6, "north_west" => 7, "north_east" => 8, "south_east" => 9][$props["shape"] ?? "north_south"] ?? 1;
		elseif($name === "farmland") $meta = (int) ($props["moisture"] ?? 0);
		elseif($name === "wheat" || $name === "pumpkin_stem" || $name === "melon_stem") $meta = (int) ($props["age"] ?? 0);
		elseif($name === "cauldron") $meta = (int) ($props["level"] ?? 0) * 2;
		elseif($name === "water" || $name === "lava") $meta = (int) ($props["level"] ?? 0);
		return [$id, $meta];
	}

	private static function doorMeta(array $props) : int{
		$dir = ["south" => 0, "west" => 1, "north" => 2, "east" => 3][$props["facing"] ?? "north"];
		if(($props["half"] ?? "lower") === "upper"){
			return 0x08 | (($props["hinge"] ?? "left") === "right" ? 0x01 : 0) | (($props["open"] ?? "false") === "true" ? 0x02 : 0);
		}
		return $dir | (($props["open"] ?? "false") === "true" ? 0x04 : 0);
	}

	private static function woodMeta(string $wood) : int{ return ["oak" => 0, "spruce" => 1, "birch" => 2, "jungle" => 3, "acacia" => 4, "dark_oak" => 5][$wood] ?? 0; }
	private static function axisMeta(string $axis) : int{ return ["y" => 0, "x" => 4, "z" => 8, "none" => 12][$axis] ?? 0; }
	private static function slabMeta(string $variant) : int{ return ["stone" => 0, "sandstone" => 1, "wooden" => 2, "cobblestone" => 3, "brick" => 4, "stone_brick" => 5, "quartz" => 6, "nether_brick" => 7][$variant] ?? 0; }
	private static function colorMeta(string $color) : int{ return ["white" => 0, "orange" => 1, "magenta" => 2, "light_blue" => 3, "yellow" => 4, "lime" => 5, "pink" => 6, "gray" => 7, "silver" => 8, "cyan" => 9, "purple" => 10, "blue" => 11, "brown" => 12, "green" => 13, "red" => 14, "black" => 15][$color] ?? 0; }
	private static function stairMeta(array $props) : int{ return ["east" => 0, "west" => 1, "south" => 2, "north" => 3][$props["facing"] ?? "north"] | (($props["half"] ?? "bottom") === "top" ? 4 : 0); }
}
