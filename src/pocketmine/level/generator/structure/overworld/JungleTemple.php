<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\ScatteredStructurePiece;
use pocketmine\level\generator\structure\StructureBuilder;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

class JungleTemple extends ScatteredStructurePiece {

	public function __construct(Vector3 $pos) {
		parent::__construct($pos, new Vector3(12, 14, 15));
	}

	public function generate(ChunkManager $level, Random $random) : void {
		$this->adjustHorizPos($level);
		$this->boundingBox->offset(new Vector3(0, -4, 0));

		$builder = new StructureBuilder($level, $this);
		$stones = [];
		$builder->addRandomBlock($stones, 4, BlockIds::COBBLESTONE);
		$builder->addRandomBlock($stones, 6, BlockIds::MOSS_STONE);

		// 一楼
		$builder->fillWithRandomBlock(new Vector3(0, 0, 0), new Vector3(11, 0, 14), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(0, 1, 0), new Vector3(11, 3, 0), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(11, 1, 1), new Vector3(11, 3, 13), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(0, 1, 1), new Vector3(0, 3, 13), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(0, 1, 14), new Vector3(11, 3, 14), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(0, 4, 0), new Vector3(11, 4, 14), $random, $stones);
		$builder->fill(new Vector3(4, 4, 0), new Vector3(7, 4, 0), BlockIds::COBBLESTONE_STAIRS, 2);
		$builder->fill(new Vector3(1, 1, 1), new Vector3(10, 3, 13), BlockIds::AIR);
		$builder->fill(new Vector3(5, 4, 7), new Vector3(6, 4, 9), BlockIds::AIR);

		// 二楼
		$builder->fillWithRandomBlock(new Vector3(2, 5, 2), new Vector3(9, 6, 2), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(9, 5, 3), new Vector3(9, 6, 11), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(2, 5, 12), new Vector3(9, 6, 12), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(2, 5, 3), new Vector3(2, 6, 11), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(1, 7, 1), new Vector3(10, 7, 13), $random, $stones);
		$builder->fill(new Vector3(3, 5, 3), new Vector3(8, 6, 11), BlockIds::AIR);
		$builder->fill(new Vector3(4, 7, 6), new Vector3(7, 7, 9), BlockIds::AIR);
		$builder->fill(new Vector3(5, 5, 2), new Vector3(6, 6, 2), BlockIds::AIR);
		$builder->fill(new Vector3(5, 6, 12), new Vector3(6, 6, 12), BlockIds::AIR);

		// 三楼
		$builder->fillWithRandomBlock(new Vector3(1, 8, 1), new Vector3(10, 9, 1), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(10, 8, 2), new Vector3(10, 9, 12), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(1, 8, 13), new Vector3(10, 9, 13), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(1, 8, 2), new Vector3(1, 9, 12), $random, $stones);
		$builder->fill(new Vector3(2, 8, 2), new Vector3(9, 9, 12), BlockIds::AIR);
		$builder->fill(new Vector3(5, 9, 1), new Vector3(6, 9, 1), BlockIds::AIR);
		$builder->fill(new Vector3(5, 9, 13), new Vector3(6, 9, 13), BlockIds::AIR);
		$builder->setBlock(new Vector3(10, 9, 5), BlockIds::AIR);
		$builder->setBlock(new Vector3(10, 9, 9), BlockIds::AIR);
		$builder->setBlock(new Vector3(1, 9, 5), BlockIds::AIR);
		$builder->setBlock(new Vector3(1, 9, 9), BlockIds::AIR);

		// 屋顶
		$builder->fillWithRandomBlock(new Vector3(1, 10, 1), new Vector3(10, 10, 4), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(8, 10, 5), new Vector3(10, 10, 9), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(1, 10, 5), new Vector3(3, 10, 9), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(1, 10, 10), new Vector3(10, 10, 13), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(3, 11, 3), new Vector3(8, 11, 5), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(7, 11, 6), new Vector3(8, 11, 8), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(3, 11, 6), new Vector3(4, 11, 8), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(3, 11, 9), new Vector3(8, 11, 11), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(4, 12, 4), new Vector3(7, 12, 10), $random, $stones);
		$builder->fill(new Vector3(4, 10, 5), new Vector3(7, 10, 9), BlockIds::AIR);
		$builder->fill(new Vector3(5, 11, 6), new Vector3(6, 11, 8), BlockIds::AIR);

		// 外墙装饰
		$builder->fillWithRandomBlock(new Vector3(2, 8, 0), new Vector3(2, 9, 0), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(4, 8, 0), new Vector3(4, 9, 0), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(7, 8, 0), new Vector3(7, 9, 0), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(9, 8, 0), new Vector3(9, 9, 0), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(5, 10, 0), new Vector3(6, 10, 0), $random, $stones);

		for ($i = 0; $i < 6; $i++) {
			$builder->fillWithRandomBlock(new Vector3(11, 8, 2 + ($i << 1)), new Vector3(11, 9, 2 + ($i << 1)), $random, $stones);
			$builder->fillWithRandomBlock(new Vector3(0, 8, 2 + ($i << 1)), new Vector3(0, 9, 2 + ($i << 1)), $random, $stones);
		}

		$builder->setBlockWithRandomBlock(new Vector3(11, 10, 5), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(11, 10, 9), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(0, 10, 5), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(0, 10, 9), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(2, 8, 14), new Vector3(2, 9, 14), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(4, 8, 14), new Vector3(4, 9, 14), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(7, 8, 14), new Vector3(7, 9, 14), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(9, 8, 14), new Vector3(9, 9, 14), $random, $stones);

		// 屋顶装饰
		$builder->fillWithRandomBlock(new Vector3(2, 11, 2), new Vector3(2, 13, 2), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(9, 11, 2), new Vector3(9, 13, 2), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(9, 11, 12), new Vector3(9, 13, 12), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(2, 11, 12), new Vector3(2, 13, 12), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(4, 13, 4), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(7, 13, 4), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(7, 13, 10), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(4, 13, 10), $random, $stones);
		$builder->fill(new Vector3(5, 13, 6), new Vector3(6, 13, 6), BlockIds::COBBLESTONE_STAIRS, 2);
		$builder->fillWithRandomBlock(new Vector3(5, 13, 7), new Vector3(6, 13, 7), $random, $stones);
		$builder->fill(new Vector3(5, 13, 8), new Vector3(6, 13, 8), BlockIds::COBBLESTONE_STAIRS, 3);

		// 一楼内部结构
		for ($i = 0; $i < 6; $i++) {
			$builder->fillWithRandomBlock(new Vector3(1, 3, 2 + ($i << 1)), new Vector3(3, 3, 2 + ($i << 1)), $random, $stones);
		}
		for ($i = 0; $i < 7; $i++) {
			$builder->fillWithRandomBlock(new Vector3(1, 1, 1 + ($i << 1)), new Vector3(1, 2, 1 + ($i << 1)), $random, $stones);
		}

		$builder->setBlockWithRandomBlock(new Vector3(2, 2, 1), $random, $stones);
		$builder->setBlock(new Vector3(3, 1, 1), BlockIds::MOSS_STONE);
		$builder->fillWithRandomBlock(new Vector3(4, 2, 1), new Vector3(5, 2, 1), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(6, 1, 1), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(6, 3, 1), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(7, 2, 1), new Vector3(9, 2, 1), $random, $stones);
		$builder->setBlock(new Vector3(8, 1, 1), BlockIds::MOSS_STONE);
		$builder->fillWithRandomBlock(new Vector3(10, 1, 1), new Vector3(10, 3, 7), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(9, 3, 1), new Vector3(9, 3, 7), $random, $stones);
		$builder->setBlock(new Vector3(9, 1, 2), BlockIds::MOSS_STONE);
		$builder->setBlock(new Vector3(9, 1, 4), BlockIds::MOSS_STONE);
		$builder->setBlock(new Vector3(8, 1, 5), BlockIds::MOSS_STONE);
		$builder->fill(new Vector3(7, 2, 5), new Vector3(7, 3, 5), BlockIds::MOSS_STONE);
		$builder->setBlock(new Vector3(6, 1, 5), BlockIds::MOSS_STONE);
		$builder->setBlockWithRandomBlock(new Vector3(6, 2, 5), $random, $stones);
		$builder->fill(new Vector3(5, 2, 5), new Vector3(5, 3, 5), BlockIds::MOSS_STONE);
		$builder->setBlock(new Vector3(4, 1, 5), BlockIds::MOSS_STONE);
		$builder->fillWithRandomBlock(new Vector3(7, 1, 6), new Vector3(7, 3, 11), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(4, 1, 6), new Vector3(4, 3, 11), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(5, 3, 11), new Vector3(6, 3, 11), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(8, 3, 11), new Vector3(10, 3, 11), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(8, 1, 11), new Vector3(10, 1, 11), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(5, 1, 8), new Vector3(6, 1, 8), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(6, 1, 7), new Vector3(6, 2, 7), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(5, 2, 7), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(6, 1, 6), new Vector3(6, 3, 6), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(5, 2, 6), new Vector3(5, 3, 6), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(8, 2, 6), new Vector3(9, 2, 6), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(8, 3, 6), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(9, 1, 7), new Vector3(9, 2, 7), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(8, 1, 7), new Vector3(8, 3, 7), $random, $stones);
		$builder->fillWithRandomBlock(new Vector3(10, 1, 8), new Vector3(10, 1, 10), $random, $stones);
		$builder->setBlock(new Vector3(10, 2, 9), BlockIds::MOSS_STONE);
		$builder->fillWithRandomBlock(new Vector3(8, 1, 8), new Vector3(8, 1, 10), $random, $stones);
		$builder->fill(new Vector3(8, 2, 11), new Vector3(10, 2, 11), BlockIds::STONE_BRICKS, 3);
		$builder->fill(new Vector3(8, 2, 12), new Vector3(10, 2, 12), BlockIds::LEVER, 3);
		$builder->setBlock(new Vector3(3, 2, 1), BlockIds::DISPENSER, 3);
		$builder->setBlock(new Vector3(9, 2, 3), BlockIds::DISPENSER, 4);
		$builder->setBlock(new Vector3(3, 2, 2), BlockIds::VINE, 4);
		$builder->fill(new Vector3(8, 2, 3), new Vector3(8, 3, 3), BlockIds::VINE, 8);
		$builder->fill(new Vector3(2, 1, 8), new Vector3(3, 1, 8), BlockIds::TRIPWIRE);
		$builder->setBlock(new Vector3(4, 1, 8), BlockIds::TRIPWIRE_HOOK, 5);
		$builder->setBlock(new Vector3(1, 1, 8), BlockIds::TRIPWIRE_HOOK, 7);
		$builder->fill(new Vector3(5, 1, 1), new Vector3(5, 1, 7), BlockIds::REDSTONE_WIRE);
		$builder->setBlock(new Vector3(4, 1, 1), BlockIds::REDSTONE_WIRE);
		$builder->fill(new Vector3(7, 1, 2), new Vector3(7, 1, 4), BlockIds::TRIPWIRE);
		$builder->setBlock(new Vector3(7, 1, 1), BlockIds::TRIPWIRE_HOOK, 4);
		$builder->setBlock(new Vector3(7, 1, 5), BlockIds::TRIPWIRE_HOOK, 6);
		$builder->fill(new Vector3(8, 1, 6), new Vector3(9, 1, 6), BlockIds::REDSTONE_WIRE);
		$builder->setBlock(new Vector3(9, 1, 5), BlockIds::REDSTONE_WIRE);
		$builder->setBlock(new Vector3(9, 2, 4), BlockIds::REDSTONE_WIRE);
		$builder->fill(new Vector3(10, 2, 8), new Vector3(10, 3, 8), BlockIds::STICKY_PISTON, 5);
		$builder->setBlock(new Vector3(9, 2, 8), BlockIds::STICKY_PISTON, 1);
		$builder->setBlock(new Vector3(10, 3, 9), BlockIds::REDSTONE_WIRE);
		$builder->fill(new Vector3(8, 2, 9), new Vector3(8, 2, 10), BlockIds::REDSTONE_WIRE);
		$builder->setBlock(new Vector3(10, 2, 10), BlockIds::UNPOWERED_REPEATER_BLOCK, 4);

		// 箱子
		$builder->setBlock(new Vector3(8, 1, 3), BlockIds::CHEST, 4);
		//$builder->setTile(new Vector3(8, 1, 3), "Chest");
		$builder->setBlock(new Vector3(9, 1, 10), BlockIds::CHEST, 2);
		//$builder->setTile(new Vector3(9, 1, 10), "Chest");

		// 二楼内部
		for ($i = 0; $i < 4; $i++) {
			$builder->fill(new Vector3(5, 4 - $i, 6 + $i), new Vector3(6, 4 - $i, 6 + $i), BlockIds::COBBLESTONE_STAIRS, 3);
		}
		$builder->fillWithRandomBlock(new Vector3(4, 5, 10), new Vector3(7, 6, 10), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(4, 5, 9), $random, $stones);
		$builder->setBlockWithRandomBlock(new Vector3(7, 5, 9), $random, $stones);

		for ($i = 0; $i < 3; $i++) {
			$builder->setBlock(new Vector3(7, 5 + $i, 8 + $i), BlockIds::COBBLESTONE_STAIRS, 2);
			$builder->setBlock(new Vector3(4, 5 + $i, 8 + $i), BlockIds::COBBLESTONE_STAIRS, 2);
		}

		// 三楼内部
		$builder->fillWithRandomBlock(new Vector3(5, 8, 5), new Vector3(6, 8, 5), $random, $stones);
		$builder->setBlock(new Vector3(7, 8, 5), BlockIds::COBBLESTONE_STAIRS, 1);
		$builder->setBlock(new Vector3(4, 8, 5), BlockIds::COBBLESTONE_STAIRS, 0);
	}
}
