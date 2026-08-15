<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\Level;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\math\Vector3;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\item\Item;
use pocketmine\tile\Chest;
use pocketmine\tile\Tile;
use pocketmine\utils\Random;
use function in_array;
use function max;

abstract class VillagePiece extends StructurePiece {

	public const TYPE_PLAINS = 0;
	public const TYPE_DESERT = 1;
	public const TYPE_SAVANNA = 2;
	public const TYPE_TAIGA = 3;
	public const TYPE_COLD = 4;

	protected int $horizPos = -1;
	protected bool $terrainRejected = false;
	protected int $type;
	protected bool $isZombieVillage;
	protected int $yOffset;

	public function __construct(?VillageStart $start, int $genDepth) {
		parent::__construct($genDepth);

		if ($start !== null) {
			$this->type = $start->type;
			$this->isZombieVillage = $start->isZombieVillage;
			$this->yOffset = $start->yOffset;
		} else {
			$this->type = self::TYPE_PLAINS;
			$this->isZombieVillage = false;
			$this->yOffset = 0;
		}
	}

	protected static function isOkBox(?BoundingBox $boundingBox) : bool {
		return $boundingBox !== null && $boundingBox->y0 > 10;
	}

	protected function getAverageGroundHeight(ChunkManager $level, BoundingBox $boundingBox) : int {
		if ($this->terrainRejected) {
			return -1;
		}
		$sum = 0;
		$count = 0;
		$liquidColumns = 0;
		$minHeight = 255;
		$maxHeight = 0;

		for ($x = $this->boundingBox->x0; $x <= $this->boundingBox->x1; $x++) {
			for ($z = $this->boundingBox->z0; $z <= $this->boundingBox->z1; $z++) {
				if ($this->boundingBox !== null) {
					$chunk = $level->getChunk($x >> 4, $z >> 4);
					if ($chunk === null || !$chunk->isGenerated()) {
						return -1;
					} else {
						$cx = $x & 0xF;
						$cz = $z & 0xF;
						$y = $chunk->getHighestBlockAt($cx, $cz);
						$id = $chunk->getBlockId($cx, $y, $cz);
						$liquids = [
							BlockIds::WATER,
							BlockIds::STILL_WATER,
							BlockIds::LAVA,
							BlockIds::STILL_LAVA
						];
						$transparent = [
							BlockIds::AIR,
							BlockIds::WATER,
							BlockIds::STILL_WATER,
							BlockIds::LAVA,
							BlockIds::STILL_LAVA,
							BlockIds::LEAVES,
							BlockIds::LEAVES2
						];
						if (in_array($id, $liquids, true)) {
							++$liquidColumns;
						}
						while (in_array($id, $transparent, true) && $y > 1) {
							$y--;
							$id = $chunk->getBlockId($cx, $y, $cz);
						}
						$sum += $y;
						$minHeight = min($minHeight, $y);
						$maxHeight = max($maxHeight, $y);
					}
					$count++;
				}
			}
		}

		if ($count === 0 || $liquidColumns * 5 > $count || $maxHeight - $minHeight > 12) {
			$this->terrainRejected = true;
			return -1;
		}
		return (int) ($sum / $count) + 1;
	}

	protected function shouldSkipTerrain() : bool {
		return $this->terrainRejected;
	}

	protected function getSpecificBlock(BlockState $block) : BlockState {
		switch ($this->type) {
			case self::TYPE_DESERT:
				switch ($block->getId()) {
					case BlockIds::LOG:
					case BlockIds::LOG2:
					case BlockIds::COBBLESTONE:
					case BlockIds::GRAVEL:
						return new BlockState(BlockIds::SANDSTONE, 0);
					case BlockIds::PLANKS:
						return new BlockState(BlockIds::SANDSTONE, 1);
					case BlockIds::WOOD_STAIRS:
					case BlockIds::SPRUCE_WOOD_STAIRS:
					case BlockIds::ACACIA_WOODEN_STAIRS:
					case BlockIds::COBBLESTONE_STAIRS:
						return new BlockState(BlockIds::SANDSTONE_STAIRS, $block->getMeta());
					case BlockIds::FENCE:
						return new BlockState(BlockIds::SANDSTONE, 1);
				}
				break;

			case self::TYPE_TAIGA:
			case self::TYPE_COLD:
				switch ($block->getId()) {
					case BlockIds::LOG:
					case BlockIds::LOG2:
						return new BlockState(BlockIds::LOG, 1); // 云杉木
					case BlockIds::PLANKS:
						return new BlockState(BlockIds::PLANKS, 1); // 云杉木板
					case BlockIds::WOOD_STAIRS:
					case BlockIds::SPRUCE_WOOD_STAIRS:
					case BlockIds::ACACIA_WOODEN_STAIRS:
						return new BlockState(BlockIds::SPRUCE_WOOD_STAIRS, $block->getMeta());
					case BlockIds::FENCE:
						return new BlockState(BlockIds::FENCE, 1); // 云杉栅栏
				}
				break;

			case self::TYPE_SAVANNA:
				switch ($block->getId()) {
					case BlockIds::LOG:
					case BlockIds::LOG2:
						return new BlockState(BlockIds::LOG2, 0); // 金合欢木
					case BlockIds::PLANKS:
						return new BlockState(BlockIds::PLANKS, 4); // 金合欢木板
					case BlockIds::WOOD_STAIRS:
					case BlockIds::SPRUCE_WOOD_STAIRS:
					case BlockIds::ACACIA_WOODEN_STAIRS:
						return new BlockState(BlockIds::ACACIA_WOODEN_STAIRS, $block->getMeta());
					case BlockIds::COBBLESTONE:
						return new BlockState(BlockIds::LOG2, 0); // 金合欢木
					case BlockIds::FENCE:
						return new BlockState(BlockIds::FENCE, 4); // 金合欢栅栏
				}
				break;
		}
		return $block;
	}

	protected function getDoorBlock() : BlockState {
		return match ($this->type) {
			self::TYPE_SAVANNA => new BlockState(BlockIds::ACACIA_DOOR_BLOCK, 0),
			self::TYPE_TAIGA, self::TYPE_COLD => new BlockState(BlockIds::SPRUCE_DOOR_BLOCK, 0),
			default => new BlockState(BlockIds::WOODEN_DOOR_BLOCK, 0),
		};
	}

	protected function getFenceBlock() : BlockState {
		return match ($this->type) {
			self::TYPE_SAVANNA => new BlockState(BlockIds::FENCE, 4),
			self::TYPE_TAIGA, self::TYPE_COLD => new BlockState(BlockIds::FENCE, 1),
			self::TYPE_DESERT => new BlockState(BlockIds::SANDSTONE, 1),
			default => new BlockState(BlockIds::FENCE, 0),
		};
	}

	protected function getPlanksBlock() : BlockState {
		return match ($this->type) {
			self::TYPE_SAVANNA => new BlockState(BlockIds::PLANKS, 4),
			self::TYPE_TAIGA, self::TYPE_COLD => new BlockState(BlockIds::PLANKS, 1),
			self::TYPE_DESERT => new BlockState(BlockIds::SANDSTONE, 1),
			default => new BlockState(BlockIds::PLANKS, 0),
		};
	}

	protected function getLogBlock() : BlockState {
		return match ($this->type) {
			self::TYPE_SAVANNA => new BlockState(BlockIds::LOG2, 0),
			self::TYPE_TAIGA, self::TYPE_COLD => new BlockState(BlockIds::LOG, 1),
			self::TYPE_DESERT => new BlockState(BlockIds::SANDSTONE, 0),
			default => new BlockState(BlockIds::LOG, 0),
		};
	}

	protected function getStairsBlock(BlockState $original) : BlockState {
		$meta = $original->getMeta();
		return match ($this->type) {
			self::TYPE_SAVANNA => new BlockState(BlockIds::ACACIA_WOODEN_STAIRS, $meta),
			self::TYPE_TAIGA, self::TYPE_COLD => new BlockState(BlockIds::SPRUCE_WOOD_STAIRS, $meta),
			self::TYPE_DESERT => new BlockState(BlockIds::SANDSTONE_STAIRS, $meta),
			default => new BlockState(BlockIds::WOOD_STAIRS, $meta),
		};
	}

	protected function placeDoor(ChunkManager $level, BoundingBox $boundingBox, Random $random, int $x, int $y, int $z, int $orientation) : void {
		if (!$this->isZombieVillage) {
			$this->generateDoor($level, $boundingBox, $random, $x, $y, $z, $orientation, $this->getDoorBlock());
		}
	}

	protected function placeTorch(ChunkManager $level, int $orientation, int $x, int $y, int $z, BoundingBox $boundingBox) : void {
		if (!$this->isZombieVillage) {
			$torchMeta = [3, 4, 2, 1][$orientation] ?? 0;
			$this->placeBlock($level, new BlockState(BlockIds::TORCH, $torchMeta), $x, $y, $z, $boundingBox);
		}
	}

	protected function fillColumnDown(ChunkManager $level, BlockState $block, int $x, int $y, int $z, BoundingBox $boundingBox) : void {
		parent::fillColumnDown($level, $this->getSpecificBlock($block), $x, $y, $z, $boundingBox);
	}

	protected function fillColumnDownWithBlock(ChunkManager $level, BlockState $block, int $x, int $y, int $z, BoundingBox $boundingBox) : void {
		parent::fillColumnDown($level, $block, $x, $y, $z, $boundingBox);
	}

	protected function placeLootChest(ChunkManager $level, BoundingBox $boundingBox, Random $random, int $x, int $y, int $z) : void {
		$worldX = $this->getWorldX($x, $z);
		$worldY = $this->getWorldY($y);
		$worldZ = $this->getWorldZ($x, $z);
		if (!$boundingBox->isInside(new Vector3($worldX, $worldY, $worldZ))) return;
		$this->placeBlock($level, new BlockState(BlockIds::CHEST, 2), $x, $y, $z, $boundingBox);
		if (!($level instanceof Level) || $level->getTile(new Vector3($worldX, $worldY, $worldZ)) instanceof Chest) return;

		$items = new ListTag("Items", []);
		$items->setTagType(NBT::TAG_Compound);
		$nbt = new CompoundTag("", [
			$items,
			new StringTag("id", Tile::CHEST),
			new IntTag("x", $worldX),
			new IntTag("y", $worldY),
			new IntTag("z", $worldZ)
		]);
		$tile = Tile::createTile("Chest", $level, $nbt);
		if (!($tile instanceof Chest)) return;
		$loot = [
			[Item::APPLE, 1, 3, 15], [Item::BREAD, 1, 3, 15], [Item::IRON_INGOT, 1, 5, 20],
			[Item::GOLD_INGOT, 1, 3, 8], [Item::DIAMOND, 1, 3, 3], [BlockIds::OBSIDIAN, 3, 7, 5],
			[Item::IRON_PICKAXE, 1, 1, 5], [Item::IRON_SWORD, 1, 1, 5], [Item::IRON_CHESTPLATE, 1, 1, 3]
		];
		for ($roll = 0, $rolls = 3 + $random->nextBoundedInt(6); $roll < $rolls; ++$roll) {
			$weight = $random->nextBoundedInt(79);
			foreach ($loot as [$id, $min, $max, $entryWeight]) {
				$weight -= $entryWeight;
				if ($weight >= 0) continue;
				$item = Item::get($id, 0, $min + $random->nextBoundedInt($max - $min + 1));
				$tile->getInventory()->setItem($random->nextBoundedInt(27), $item);
				break;
			}
		}
	}

	public function setType(int $type) : void {
		$this->type = $type;
	}

	public function getTypeId() : int {
		return $this->type;
	}

	public function isZombieVillage() : bool {
		return $this->isZombieVillage;
	}

	public function getYOffset() : int {
		return $this->yOffset;
	}

	protected function generateChildLeft(VillageStart $start, array &$pieces, Random $random, int $yOffset, int $horizontalOffset) : ?StructurePiece {
		$orientation = $this->getOrientation();
		if ($orientation !== null) {
			return match ($orientation) {
				2, 3 => VillagePiecesHelper::generatePieceFromSmallDoor($start, $pieces, $random,
					$this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z0 - 1, 0, $this->getGenDepth()),
				default => VillagePiecesHelper::generatePieceFromSmallDoor($start, $pieces, $random,
					$this->boundingBox->x0 - 1, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z0 + $horizontalOffset, 2, $this->getGenDepth()),
			};
		}
		return null;
	}

	protected function generateChildRight(VillageStart $start, array &$pieces, Random $random, int $yOffset, int $horizontalOffset) : ?StructurePiece {
		$orientation = $this->getOrientation();
		if ($orientation !== null) {
			return match ($orientation) {
				2, 3 => VillagePiecesHelper::generatePieceFromSmallDoor($start, $pieces, $random,
					$this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z1 + 1, 1, $this->getGenDepth()),
				default => VillagePiecesHelper::generatePieceFromSmallDoor($start, $pieces, $random,
					$this->boundingBox->x1 + 1, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z0 + $horizontalOffset, 3, $this->getGenDepth()),
			};
		}
		return null;
	}

	protected function generateChildForward(VillageStart $start, array &$pieces, Random $random, int $horizontalOffset, int $yOffset) : ?StructurePiece {
		$orientation = $this->getOrientation();
		if ($orientation !== null) {
			return match ($orientation) {
				1 => VillagePiecesHelper::generatePieceFromSmallDoor($start, $pieces, $random,
					$this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z1 + 1, $orientation, $this->getGenDepth()),
				2 => VillagePiecesHelper::generatePieceFromSmallDoor($start, $pieces, $random,
					$this->boundingBox->x0 - 1, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z0 + $horizontalOffset, $orientation, $this->getGenDepth()),
				3 => VillagePiecesHelper::generatePieceFromSmallDoor($start, $pieces, $random,
					$this->boundingBox->x1 + 1, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z0 + $horizontalOffset, $orientation, $this->getGenDepth()),
				default => VillagePiecesHelper::generatePieceFromSmallDoor($start, $pieces, $random,
					$this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z0 - 1, $orientation, $this->getGenDepth()),
			};
		}
		return null;
	}
}
