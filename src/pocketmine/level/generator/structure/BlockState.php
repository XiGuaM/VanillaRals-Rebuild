<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure;

use pocketmine\block\BlockIds;

class BlockState {
	private static $air = null;

	public function __construct(private int $id, private int $meta = 0)
	{
	}

	public static function AIR() : self {
		if (self::$air === null) {
			self::$air = new self(BlockIds::AIR, 0);
		}
		return self::$air;
	}

	public function getId() : int {
		return $this->id;
	}

	public function getMeta() : int {
		return $this->meta;
	}

	public function equals(self $other) : bool {
		return $this->id === $other->id && $this->meta === $other->meta;
	}

	public function rotate(int $rotation) : self {
		$rotatedMeta = $this->meta;

			switch ($this->id) {
			case BlockIds::COBBLESTONE_STAIRS:
			case BlockIds::SANDSTONE_STAIRS:
			case BlockIds::STONE_BRICK_STAIRS:
			case BlockIds::WOOD_STAIRS:
			case BlockIds::SPRUCE_WOOD_STAIRS:
			case BlockIds::ACACIA_WOODEN_STAIRS:
			case BlockIds::NETHER_BRICKS_STAIRS:
			case BlockIds::QUARTZ_STAIRS:
				$direction = $this->meta & 0x03;
				$upsideDown = $this->meta & 0x04;

				$directionMap = [
					0 => [0, 1, 2, 3],
					1 => [2, 3, 1, 0],
					2 => [1, 0, 3, 2],
					3 => [3, 2, 0, 1]
				];

				$newDirection = $directionMap[$rotation][$direction];
				$rotatedMeta = $newDirection | $upsideDown;
				break;

			case BlockIds::WOODEN_DOOR_BLOCK:
			case BlockIds::SPRUCE_DOOR_BLOCK:
			case BlockIds::BIRCH_DOOR_BLOCK:
			case BlockIds::JUNGLE_DOOR_BLOCK:
			case BlockIds::ACACIA_DOOR_BLOCK:
			case BlockIds::DARK_OAK_DOOR_BLOCK:
			case BlockIds::IRON_DOOR_BLOCK:
				if ($this->meta < 8) {
					$direction = $this->meta & 0x03;
					$directionMap = [
						0 => [0, 1, 2, 3],
						1 => [1, 2, 3, 0],
						2 => [2, 3, 0, 1],
						3 => [3, 0, 1, 2]
					];
					$rotatedMeta = $directionMap[$rotation][$direction];
				}
				break;

			case BlockIds::TORCH:
				if ($this->meta >= 1 && $this->meta <= 4) {
					$direction = $this->meta;
					$directionMap = [
						0 => [0, 1, 2, 3, 4],
						1 => [0, 3, 4, 2, 1],
						2 => [0, 2, 1, 4, 3],
						3 => [0, 4, 3, 1, 2]
					];
					$rotatedMeta = $directionMap[$rotation][$direction];
				}
				break;

			case BlockIds::CHEST:
			case BlockIds::FURNACE:
			case BlockIds::BURNING_FURNACE:
			case BlockIds::LADDER:
				if ($this->meta >= 2 && $this->meta <= 5) {
					$directionMap = [
						0 => [2 => 2, 3 => 3, 4 => 4, 5 => 5],
						1 => [2 => 5, 3 => 4, 4 => 2, 5 => 3],
						2 => [2 => 3, 3 => 2, 4 => 5, 5 => 4],
						3 => [2 => 4, 3 => 5, 4 => 3, 5 => 2]
					];
					$rotatedMeta = $directionMap[$rotation][$this->meta];
				}
				break;

		}

		return new self($this->id, $rotatedMeta);
	}

	public function transform(?int $orientation) : self {
		if ($orientation === null) {
			return new self($this->id, $this->meta);
		}

		$meta = $this->meta;
		switch ($this->id) {
			case BlockIds::COBBLESTONE_STAIRS:
			case BlockIds::SANDSTONE_STAIRS:
			case BlockIds::STONE_BRICK_STAIRS:
			case BlockIds::WOOD_STAIRS:
			case BlockIds::SPRUCE_WOOD_STAIRS:
			case BlockIds::ACACIA_WOODEN_STAIRS:
			case BlockIds::NETHER_BRICKS_STAIRS:
			case BlockIds::QUARTZ_STAIRS:
				$maps = [
					[3, 2, 1, 0],
					[2, 3, 1, 0],
					[1, 0, 3, 2],
					[0, 1, 3, 2]
				];
				$meta = $maps[$orientation][$this->meta & 3] | ($this->meta & 4);
				break;

			case BlockIds::TORCH:
				if ($meta >= 1 && $meta <= 4) {
					$maps = [
						[1 => 1, 2 => 2, 3 => 4, 4 => 3],
						[1 => 1, 2 => 2, 3 => 3, 4 => 4],
						[1 => 3, 2 => 4, 3 => 2, 4 => 1],
						[1 => 3, 2 => 4, 3 => 1, 4 => 2]
					];
					$meta = $maps[$orientation][$meta];
				}
				break;

			case BlockIds::CHEST:
			case BlockIds::FURNACE:
			case BlockIds::BURNING_FURNACE:
			case BlockIds::LADDER:
				if ($meta >= 2 && $meta <= 5) {
					$maps = [
						[2 => 2, 3 => 3, 4 => 4, 5 => 5],
						[2 => 3, 3 => 2, 4 => 4, 5 => 5],
						[2 => 4, 3 => 5, 4 => 2, 5 => 3],
						[2 => 5, 3 => 4, 4 => 2, 5 => 3]
					];
					$meta = $maps[$orientation][$meta];
				}
				break;

			case BlockIds::WOODEN_DOOR_BLOCK:
			case BlockIds::SPRUCE_DOOR_BLOCK:
			case BlockIds::BIRCH_DOOR_BLOCK:
			case BlockIds::JUNGLE_DOOR_BLOCK:
			case BlockIds::ACACIA_DOOR_BLOCK:
			case BlockIds::DARK_OAK_DOOR_BLOCK:
			case BlockIds::IRON_DOOR_BLOCK:
				if (($meta & 8) === 0) {
					$maps = [
						[0, 1, 2, 3],
						[2, 1, 0, 3],
						[1, 2, 3, 0],
						[3, 0, 1, 2]
					];
					$meta = $maps[$orientation][$meta & 3] | ($meta & 4);
				}
				break;
		}

		return new self($this->id, $meta);
	}

	public static function stairMeta(int $direction, bool $upsideDown = false) : int {
		return $direction | ($upsideDown ? 0x04 : 0x00);
	}
}
