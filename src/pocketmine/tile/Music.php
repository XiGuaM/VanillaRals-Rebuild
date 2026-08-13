<?php

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\block\Block;
use pocketmine\level\Level;
use pocketmine\level\sound\NoteblockSound;
use pocketmine\math\Facing;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;

class Music extends Spawnable {

	protected $note = 0;
	protected $powered = false;

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);
		if (isset($this->namedtag->note)) {
			$this->note = $this->namedtag->note->getValue();
		}
		if (isset($this->namedtag->powered)) {
			$this->powered = $this->namedtag->powered->getValue() != 0;
		}
	}

	public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->note = new ByteTag("note", $this->note);
		$this->namedtag->powered = new ByteTag("powered", $this->powered);
	}

	public function getName() : string {
		return "NoteBlock";
	}

	public function getPitch() : int {
		return $this->note;
	}

	public function addPitch() {
		$this->note++;
		if ($this->note > 24) {
			$this->note = 0;
		}
	}

	public function getSound() : int {
		$down = $this->getBlock()->getSide(Facing::DOWN);
		return match ($down->getId()) {
			Block::WOOD, Block::WOOD2, Block::WOODEN_PLANK, Block::WOODEN_SLABS, Block::DOUBLE_WOOD_SLABS, Block::OAK_WOODEN_STAIRS, Block::SPRUCE_WOODEN_STAIRS, Block::BIRCH_WOODEN_STAIRS, Block::JUNGLE_WOODEN_STAIRS, Block::ACACIA_WOODEN_STAIRS, Block::DARK_OAK_WOODEN_STAIRS, Block::FENCE, Block::FENCE_GATE, Block::FENCE_GATE_SPRUCE, Block::FENCE_GATE_BIRCH, Block::FENCE_GATE_JUNGLE, Block::FENCE_GATE_DARK_OAK, Block::FENCE_GATE_ACACIA, Block::SPRUCE_WOOD_STAIRS, Block::BOOKSHELF, Block::CHEST, Block::CRAFTING_TABLE, Block::SIGN_POST, Block::WALL_SIGN, Block::DOOR_BLOCK, Block::NOTEBLOCK => NoteblockSound::INSTRUMENT_BASS,
			Block::SAND, Block::SOUL_SAND => NoteblockSound::INSTRUMENT_TABOUR,
			Block::GLASS, Block::GLASS_PANE => NoteblockSound::INSTRUMENT_CLICK,
			Block::STONE, Block::COBBLESTONE, Block::SANDSTONE, Block::MOSS_STONE, Block::BRICKS, Block::STONE_BRICK, Block::NETHER_BRICKS, Block::QUARTZ_BLOCK, Block::SLAB, Block::COBBLESTONE_STAIRS, Block::BRICK_STAIRS, Block::STONE_BRICK_STAIRS, Block::NETHER_BRICKS_STAIRS, Block::SANDSTONE_STAIRS, Block::QUARTZ_STAIRS, Block::COBBLESTONE_WALL, Block::NETHER_BRICK_FENCE, Block::BEDROCK, Block::GOLD_ORE, Block::IRON_ORE, Block::COAL_ORE, Block::LAPIS_ORE, Block::DIAMOND_ORE, Block::REDSTONE_ORE, Block::GLOWING_REDSTONE_ORE, Block::EMERALD_ORE, Block::FURNACE, Block::BURNING_FURNACE, Block::OBSIDIAN, Block::MONSTER_SPAWNER, Block::NETHERRACK, Block::ENCHANTING_TABLE, Block::END_STONE, Block::STAINED_CLAY, Block::COAL_BLOCK => NoteblockSound::INSTRUMENT_BASS_DRUM,
			default => NoteblockSound::INSTRUMENT_PIANO,
		};
	}

	public function isPowered() : bool {
		return $this->powered;
	}

	public function setPowered(bool $powered) {
		$this->powered = $powered;
	}

	public function getSpawnCompound(){
		$nbt = new CompoundTag("", [
			new StringTag("id", Tile::MUSIC),
			new IntTag("x", (int) $this->x),
			new IntTag("y", (int) $this->y),
			new IntTag("z", (int) $this->z),
			new ByteTag("note", $this->note)
		]);
		return $nbt;
	}
}
