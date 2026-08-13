<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\ScatteredStructurePiece;
use pocketmine\level\generator\structure\StructureBuilder;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

class DesertPyramid extends ScatteredStructurePiece {

	public function __construct(Vector3 $pos) {
		parent::__construct($pos->add(0, -18, 0), new Vector3(21, 29, 21));
	}

	public function generate(ChunkManager $level, Random $random) : void {
		$builder = new StructureBuilder($level, $this);

		// 底部基座
		for ($x = 0; $x < 21; $x++) {
			for ($z = 0; $z < 21; $z++) {
				$builder->setBlockDownward(new Vector3($x, 13, $z), BlockIds::SANDSTONE);
			}
		}

		// 基础填充
		$builder->fill(new Vector3(0, 14, 0), new Vector3(20, 18, 20), BlockIds::SANDSTONE);

		// 金字塔层级
		for ($i = 1; $i <= 9; $i++) {
			$builder->fill(new Vector3($i, $i + 18, $i), new Vector3(20 - $i, $i + 18, 20 - $i), BlockIds::SANDSTONE);
			$builder->fill(new Vector3($i + 1, $i + 18, $i + 1), new Vector3(19 - $i, $i + 18, 19 - $i), BlockIds::AIR);
		}

		// 东塔
		$builder->fill(new Vector3(0, 18, 0), new Vector3(4, 27, 4), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(1, 28, 1), new Vector3(3, 28, 3), BlockIds::SANDSTONE);
		$builder->setBlock(new Vector3(2, 28, 0), BlockIds::SANDSTONE_STAIRS, 2);
		$builder->setBlock(new Vector3(4, 28, 2), BlockIds::SANDSTONE_STAIRS, 1);
		$builder->setBlock(new Vector3(2, 28, 4), BlockIds::SANDSTONE_STAIRS, 3);
		$builder->setBlock(new Vector3(0, 28, 2), BlockIds::SANDSTONE_STAIRS, 0);
		$builder->fill(new Vector3(1, 19, 5), new Vector3(3, 22, 11), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(2, 22, 4), new Vector3(2, 24, 4), BlockIds::AIR);
		$builder->fill(new Vector3(1, 19, 3), new Vector3(2, 20, 3), BlockIds::SANDSTONE);
		$builder->setBlock(new Vector3(1, 19, 2), BlockIds::SANDSTONE);
		$builder->setBlock(new Vector3(1, 20, 2), BlockIds::STONE_SLAB, 1);
		$builder->setBlock(new Vector3(2, 19, 2), BlockIds::SANDSTONE_STAIRS, 1);

		for ($i = 0; $i < 2; $i++) {
			$builder->setBlock(new Vector3(2, 21 + $i, 4 + $i), BlockIds::SANDSTONE_STAIRS, 2);
		}

		// 西塔
		$builder->fill(new Vector3(16, 18, 0), new Vector3(20, 27, 4), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(17, 28, 1), new Vector3(19, 28, 3), BlockIds::SANDSTONE);
		$builder->setBlock(new Vector3(18, 28, 0), BlockIds::SANDSTONE_STAIRS, 2);
		$builder->setBlock(new Vector3(20, 28, 2), BlockIds::SANDSTONE_STAIRS, 1);
		$builder->setBlock(new Vector3(18, 28, 4), BlockIds::SANDSTONE_STAIRS, 3);
		$builder->setBlock(new Vector3(16, 28, 2), BlockIds::SANDSTONE_STAIRS, 0);
		$builder->fill(new Vector3(17, 19, 5), new Vector3(19, 22, 11), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(18, 22, 4), new Vector3(18, 24, 4), BlockIds::AIR);
		$builder->fill(new Vector3(18, 19, 3), new Vector3(19, 20, 3), BlockIds::SANDSTONE);
		$builder->setBlock(new Vector3(19, 19, 2), BlockIds::SANDSTONE);
		$builder->setBlock(new Vector3(19, 20, 2), BlockIds::STONE_SLAB, 1);
		$builder->setBlock(new Vector3(18, 19, 2), BlockIds::SANDSTONE_STAIRS, 0);

		for ($i = 0; $i < 2; $i++) {
			$builder->setBlock(new Vector3(18, 21 + $i, 4 + $i), BlockIds::SANDSTONE_STAIRS, 2);
		}

		// 塔楼装饰
		for ($i = 0; $i < 2; $i++) {
			$offset = $i << 4;
			// 正面
			$builder->fill(new Vector3(1 + $offset, 20, 0), new Vector3(1 + $offset, 21, 0), BlockIds::SANDSTONE, 2);
			$builder->fill(new Vector3(2 + $offset, 20, 0), new Vector3(2 + $offset, 21, 0), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->fill(new Vector3(3 + $offset, 20, 0), new Vector3(3 + $offset, 21, 0), BlockIds::SANDSTONE, 2);
			$builder->setBlock(new Vector3(1 + $offset, 22, 0), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->setBlock(new Vector3(2 + $offset, 22, 0), BlockIds::SANDSTONE, 1);
			$builder->setBlock(new Vector3(3 + $offset, 22, 0), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->setBlock(new Vector3(1 + $offset, 23, 0), BlockIds::SANDSTONE, 2);
			$builder->setBlock(new Vector3(2 + $offset, 23, 0), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->setBlock(new Vector3(3 + $offset, 23, 0), BlockIds::SANDSTONE, 2);
			$builder->setBlock(new Vector3(1 + $offset, 24, 0), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->setBlock(new Vector3(2 + $offset, 24, 0), BlockIds::SANDSTONE, 1);
			$builder->setBlock(new Vector3(3 + $offset, 24, 0), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->fill(new Vector3(1 + $offset, 25, 0), new Vector3(3 + $offset, 25, 0), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->fill(new Vector3(1 + $offset, 26, 0), new Vector3(3 + $offset, 26, 0), BlockIds::SANDSTONE, 2);

			// 侧面
			$builder->fill(new Vector3($i * 20, 20, 1), new Vector3($i * 20, 21, 1), BlockIds::SANDSTONE, 2);
			$builder->fill(new Vector3($i * 20, 20, 2), new Vector3($i * 20, 21, 2), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->fill(new Vector3($i * 20, 20, 3), new Vector3($i * 20, 21, 3), BlockIds::SANDSTONE, 2);
			$builder->setBlock(new Vector3($i * 20, 22, 1), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->setBlock(new Vector3($i * 20, 22, 2), BlockIds::SANDSTONE, 1);
			$builder->setBlock(new Vector3($i * 20, 22, 3), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->setBlock(new Vector3($i * 20, 23, 1), BlockIds::SANDSTONE, 2);
			$builder->setBlock(new Vector3($i * 20, 23, 2), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->setBlock(new Vector3($i * 20, 23, 3), BlockIds::SANDSTONE, 2);
			$builder->setBlock(new Vector3($i * 20, 24, 1), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->setBlock(new Vector3($i * 20, 24, 2), BlockIds::SANDSTONE, 1);
			$builder->setBlock(new Vector3($i * 20, 24, 3), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->fill(new Vector3($i * 20, 25, 1), new Vector3($i * 20, 25, 3), BlockIds::STAINED_HARDENED_CLAY, 1);
			$builder->fill(new Vector3($i * 20, 26, 1), new Vector3($i * 20, 26, 3), BlockIds::SANDSTONE, 2);
		}

		// 正门入口
		$builder->fill(new Vector3(8, 18, 1), new Vector3(12, 22, 4), BlockIds::SANDSTONE, 0, BlockIds::AIR, 0);
		$builder->fill(new Vector3(9, 19, 0), new Vector3(11, 21, 4), BlockIds::AIR);
		$builder->fill(new Vector3(9, 19, 1), new Vector3(9, 20, 1), BlockIds::SANDSTONE, 2);
		$builder->fill(new Vector3(11, 19, 1), new Vector3(11, 20, 1), BlockIds::SANDSTONE, 2);
		$builder->fill(new Vector3(9, 21, 1), new Vector3(11, 21, 1), BlockIds::SANDSTONE, 2);
		$builder->fill(new Vector3(8, 18, 0), new Vector3(8, 21, 0), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(12, 18, 0), new Vector3(12, 21, 0), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(8, 22, 0), new Vector3(12, 22, 0), BlockIds::SANDSTONE, 2);
		$builder->setBlock(new Vector3(8, 23, 0), BlockIds::SANDSTONE, 2);
		$builder->setBlock(new Vector3(9, 23, 0), BlockIds::STAINED_HARDENED_CLAY, 1);
		$builder->setBlock(new Vector3(10, 23, 0), BlockIds::SANDSTONE, 1);
		$builder->setBlock(new Vector3(11, 23, 0), BlockIds::STAINED_HARDENED_CLAY, 1);
		$builder->setBlock(new Vector3(12, 23, 0), BlockIds::SANDSTONE, 2);
		$builder->fill(new Vector3(9, 24, 0), new Vector3(11, 24, 0), BlockIds::SANDSTONE, 2);

		// 东入口
		$builder->fill(new Vector3(5, 23, 9), new Vector3(5, 25, 11), BlockIds::SANDSTONE, 2);
		$builder->fill(new Vector3(6, 25, 9), new Vector3(6, 25, 11), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(5, 23, 10), new Vector3(6, 24, 10), BlockIds::AIR);

		// 西入口
		$builder->fill(new Vector3(15, 23, 9), new Vector3(15, 25, 11), BlockIds::SANDSTONE, 2);
		$builder->fill(new Vector3(14, 25, 9), new Vector3(14, 25, 11), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(14, 23, 10), new Vector3(15, 24, 10), BlockIds::AIR);

		// 走廊到东塔
		$builder->fill(new Vector3(4, 19, 1), new Vector3(8, 21, 3), BlockIds::SANDSTONE, 0, BlockIds::AIR, 0);
		$builder->fill(new Vector3(4, 19, 2), new Vector3(8, 20, 2), BlockIds::AIR);

		// 走廊到西塔
		$builder->fill(new Vector3(12, 19, 1), new Vector3(16, 21, 3), BlockIds::SANDSTONE, 0, BlockIds::AIR, 0);
		$builder->fill(new Vector3(12, 19, 2), new Vector3(16, 20, 2), BlockIds::AIR);

		// 一楼中间柱子
		$builder->fill(new Vector3(8, 19, 8), new Vector3(8, 21, 8), BlockIds::SANDSTONE, 2);
		$builder->fill(new Vector3(12, 19, 8), new Vector3(12, 21, 8), BlockIds::SANDSTONE, 2);
		$builder->fill(new Vector3(12, 19, 12), new Vector3(12, 21, 12), BlockIds::SANDSTONE, 2);
		$builder->fill(new Vector3(8, 19, 12), new Vector3(8, 21, 12), BlockIds::SANDSTONE, 2);

		// 二楼
		$builder->fill(new Vector3(5, 22, 5), new Vector3(15, 22, 15), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(9, 22, 9), new Vector3(11, 22, 11), BlockIds::AIR);

		// 东西走廊
		$builder->fill(new Vector3(3, 19, 5), new Vector3(3, 20, 11), BlockIds::AIR);
		$builder->fill(new Vector3(4, 21, 5), new Vector3(4, 21, 16), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(17, 19, 5), new Vector3(17, 20, 11), BlockIds::AIR);
		$builder->fill(new Vector3(16, 21, 5), new Vector3(16, 21, 16), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(2, 19, 12), new Vector3(2, 19, 18), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(18, 19, 12), new Vector3(18, 19, 18), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(3, 19, 18), new Vector3(18, 19, 18), BlockIds::SANDSTONE);

		for ($i = 0; $i < 7; $i++) {
			$builder->setBlock(new Vector3(4, 19, 5 + ($i << 1)), BlockIds::SANDSTONE, 2);
			$builder->setBlock(new Vector3(4, 20, 5 + ($i << 1)), BlockIds::SANDSTONE, 1);
			$builder->setBlock(new Vector3(16, 19, 5 + ($i << 1)), BlockIds::SANDSTONE, 2);
			$builder->setBlock(new Vector3(16, 20, 5 + ($i << 1)), BlockIds::SANDSTONE, 1);
		}

		// 地面图案
		$builder->setBlock(new Vector3(9, 18, 9), BlockIds::STAINED_HARDENED_CLAY, 1);
		$builder->setBlock(new Vector3(11, 18, 9), BlockIds::STAINED_HARDENED_CLAY, 1);
		$builder->setBlock(new Vector3(11, 18, 11), BlockIds::STAINED_HARDENED_CLAY, 1);
		$builder->setBlock(new Vector3(9, 18, 11), BlockIds::STAINED_HARDENED_CLAY, 1);
		$builder->setBlock(new Vector3(10, 18, 10), BlockIds::STAINED_HARDENED_CLAY, 11);
		$builder->fill(new Vector3(10, 18, 7), new Vector3(10, 18, 8), BlockIds::STAINED_HARDENED_CLAY, 1);
		$builder->fill(new Vector3(12, 18, 10), new Vector3(13, 18, 10), BlockIds::STAINED_HARDENED_CLAY, 1);
		$builder->fill(new Vector3(10, 18, 12), new Vector3(10, 18, 13), BlockIds::STAINED_HARDENED_CLAY, 1);
		$builder->fill(new Vector3(7, 18, 10), new Vector3(8, 18, 10), BlockIds::STAINED_HARDENED_CLAY, 1);

		// 陷阱室
		$builder->fill(new Vector3(8, 0, 8), new Vector3(12, 3, 12), BlockIds::SANDSTONE, 2);
		$builder->fill(new Vector3(8, 4, 8), new Vector3(12, 4, 12), BlockIds::SANDSTONE, 1);
		$builder->fill(new Vector3(8, 5, 8), new Vector3(12, 5, 12), BlockIds::SANDSTONE, 2);
		$builder->fill(new Vector3(8, 6, 8), new Vector3(12, 13, 12), BlockIds::SANDSTONE);
		$builder->fill(new Vector3(9, 3, 9), new Vector3(11, 17, 11), BlockIds::AIR);
		$builder->fill(new Vector3(9, 1, 9), new Vector3(11, 1, 11), BlockIds::TNT);
		$builder->fill(new Vector3(9, 2, 9), new Vector3(11, 2, 11), BlockIds::SANDSTONE, 2);

		// 压力板通道
		$builder->fill(new Vector3(10, 3, 8), new Vector3(10, 4, 8), BlockIds::AIR);
		$builder->setBlock(new Vector3(10, 3, 7), BlockIds::SANDSTONE, 2);
		$builder->setBlock(new Vector3(10, 4, 7), BlockIds::SANDSTONE, 1);
		$builder->fill(new Vector3(12, 3, 10), new Vector3(12, 4, 10), BlockIds::AIR);
		$builder->setBlock(new Vector3(13, 3, 10), BlockIds::SANDSTONE, 2);
		$builder->setBlock(new Vector3(13, 4, 10), BlockIds::SANDSTONE, 1);
		$builder->fill(new Vector3(10, 3, 12), new Vector3(10, 4, 12), BlockIds::AIR);
		$builder->setBlock(new Vector3(10, 3, 13), BlockIds::SANDSTONE, 2);
		$builder->setBlock(new Vector3(10, 4, 13), BlockIds::SANDSTONE, 1);
		$builder->fill(new Vector3(8, 3, 10), new Vector3(8, 4, 10), BlockIds::AIR);
		$builder->setBlock(new Vector3(7, 3, 10), BlockIds::SANDSTONE, 2);
		$builder->setBlock(new Vector3(7, 4, 10), BlockIds::SANDSTONE, 1);
		$builder->setBlock(new Vector3(10, 3, 10), BlockIds::STONE_PRESSURE_PLATE);

		// 放置箱子
		$builder->setBlock(new Vector3(10, 3, 12), BlockIds::CHEST, 2);
		//$builder->setTile(new Vector3(10, 3, 12), "Chest");

		$builder->setBlock(new Vector3(8, 3, 10), BlockIds::CHEST, 5);
		//$builder->setTile(new Vector3(8, 3, 10), "Chest");

		$builder->setBlock(new Vector3(10, 3, 8), BlockIds::CHEST, 3);
		//$builder->setTile(new Vector3(10, 3, 8), "Chest");

		$builder->setBlock(new Vector3(12, 3, 10), BlockIds::CHEST, 4);
		//$builder->setTile(new Vector3(12, 3, 10), "Chest");
	}
}
