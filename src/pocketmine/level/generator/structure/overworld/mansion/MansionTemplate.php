<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\mansion;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;

final class MansionTemplate{
	private static $cache = [];
	private $size;
	private $blocks;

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
			$marker = "";
			if($block->hasTag("nbt", CompoundTag::class)) $marker = $block->getCompoundTag("nbt")->getString("metadata", "", true);
			$blocks[] = [$pos[0], $pos[1], $pos[2], $state[0], $state[1], $marker];
		}
		return self::$cache[$name] = new self($size, $blocks);
	}

	private function __construct(array $size, array $blocks){ $this->size = $size; $this->blocks = $blocks; }

	public function place(ChunkManager $world, int $originX, int $originY, int $originZ, int $rotation, int $chunkX, int $chunkZ) : array{
		$markers = [];
		foreach($this->blocks as $block){
			[$x, $y, $z] = self::rotatePosition($block[0], $block[1], $block[2], $this->size[0], $this->size[2], $rotation);
			$worldX = $originX + $x;
			$worldZ = $originZ + $z;
			if(($worldX >> 4) !== $chunkX || ($worldZ >> 4) !== $chunkZ) continue;
			if($block[5] !== ""){
				$markers[] = [$block[5], $worldX, $originY + $y, $worldZ];
				continue;
			}
			[$id, $meta] = self::rotateBlock($block[3], $block[4], $rotation);
			$world->setBlockIdAt($worldX, $originY + $y, $worldZ, $id);
			$world->setBlockDataAt($worldX, $originY + $y, $worldZ, $meta);
		}
		return $markers;
	}

	private static function rotatePosition(int $x, int $y, int $z, int $width, int $depth, int $rotation) : array{
		return match($rotation & 3){
			1 => [$depth - 1 - $z, $y, $x],
			2 => [$width - 1 - $x, $y, $depth - 1 - $z],
			3 => [$z, $y, $width - 1 - $x],
			default => [$x, $y, $z]
		};
	}

	private static function rotateBlock(int $id, int $meta, int $rotation) : array{
		if($rotation === 0) return [$id, $meta];
		if(in_array($id, [BlockIds::WOOD_STAIRS, BlockIds::COBBLESTONE_STAIRS, BlockIds::STONE_BRICK_STAIRS, BlockIds::DARK_OAK_WOOD_STAIRS], true)){
			$map = [[0,1,2,3], [2,3,1,0], [1,0,3,2], [3,2,0,1]];
			$meta = $map[$rotation][$meta & 3] | ($meta & 4);
		}elseif(in_array($id, [BlockIds::CHEST, BlockIds::LADDER], true) && $meta >= 2 && $meta <= 5){
			$map = [[], [2=>5,3=>4,4=>2,5=>3], [2=>3,3=>2,4=>5,5=>4], [2=>4,3=>5,4=>3,5=>2]];
			$meta = $map[$rotation][$meta];
		}
		return [$id, $meta];
	}

	private static function convertState(CompoundTag $state) : array{
		$name = $state->getString("Name");
		$name = substr($name, strpos($name, ":") + 1);
		$props = [];
		if($state->hasTag("Properties", CompoundTag::class)) foreach($state->getCompoundTag("Properties") as $key => $tag) $props[$key] = $tag->getValue();
		$idMap = ["air"=>0,"stone"=>1,"dirt"=>3,"cobblestone"=>4,"planks"=>5,"sapling"=>6,"water"=>9,"lava"=>11,"log"=>17,"glass"=>20,"lapis_block"=>22,"bed"=>26,"web"=>30,"wool"=>35,"brown_mushroom"=>39,"red_mushroom"=>40,"double_stone_slab"=>43,"stone_slab"=>44,"tnt"=>46,"bookshelf"=>47,"obsidian"=>49,"torch"=>50,"mob_spawner"=>52,"oak_stairs"=>53,"chest"=>54,"redstone_wire"=>55,"diamond_block"=>57,"crafting_table"=>58,"wheat"=>59,"farmland"=>60,"ladder"=>65,"rail"=>66,"stone_stairs"=>67,"lever"=>69,"iron_door"=>71,"fence"=>85,"pumpkin"=>86,"monster_egg"=>97,"stonebrick"=>98,"iron_bars"=>101,"glass_pane"=>102,"melon_block"=>103,"pumpkin_stem"=>104,"melon_stem"=>105,"vine"=>106,"waterlily"=>111,"cauldron"=>118,"cobblestone_wall"=>139,"flower_pot"=>140,"anvil"=>145,"trapped_chest"=>146,"wooden_slab"=>158,"stained_hardened_clay"=>159,"stained_glass_pane"=>160,"leaves2"=>161,"log2"=>162,"dark_oak_stairs"=>164,"wall_banner"=>177,"dark_oak_fence_gate"=>186,"dark_oak_door"=>197,"structure_block"=>252,"birch_stairs"=>135,"birch_fence"=>85,"dark_oak_fence"=>85,"carpet"=>171];
		$id = $idMap[$name] ?? BlockIds::AIR;
		$meta = 0;
		if($name === "planks") $meta = self::woodMeta($props["variant"] ?? "oak");
		elseif($name === "log") $meta = self::woodMeta($props["variant"] ?? "oak") | self::axisMeta($props["axis"] ?? "y");
		elseif($name === "log2") $meta = (($props["variant"] ?? "acacia") === "dark_oak" ? 1 : 0) | self::axisMeta($props["axis"] ?? "y");
		elseif(isset($props["color"])) $meta = self::colorMeta($props["color"]);
		elseif(str_ends_with($name, "stairs")) $meta = self::stairMeta($props);
		elseif($name === "chest" || $name === "ladder") $meta = ["north"=>2,"south"=>3,"west"=>4,"east"=>5][$props["facing"] ?? "north"];
		elseif($name === "torch") $meta = ["east"=>1,"west"=>2,"south"=>3,"north"=>4,"up"=>5][$props["facing"] ?? "up"];
		elseif($name === "vine") foreach(["south"=>1,"west"=>2,"north"=>4,"east"=>8] as $face=>$bit) if(($props[$face] ?? "false") === "true") $meta |= $bit;
		return [$id, $meta];
	}

	private static function woodMeta(string $wood) : int{ return ["oak"=>0,"spruce"=>1,"birch"=>2,"jungle"=>3,"acacia"=>4,"dark_oak"=>5][$wood] ?? 0; }
	private static function axisMeta(string $axis) : int{ return ["y"=>0,"x"=>4,"z"=>8,"none"=>12][$axis] ?? 0; }
	private static function colorMeta(string $color) : int{ return ["white"=>0,"orange"=>1,"magenta"=>2,"light_blue"=>3,"yellow"=>4,"lime"=>5,"pink"=>6,"gray"=>7,"silver"=>8,"cyan"=>9,"purple"=>10,"blue"=>11,"brown"=>12,"green"=>13,"red"=>14,"black"=>15][$color] ?? 0; }
	private static function stairMeta(array $props) : int{ return ["east"=>0,"west"=>1,"south"=>2,"north"=>3][$props["facing"] ?? "north"] | (($props["half"] ?? "bottom") === "top" ? 4 : 0); }
}
