<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\ScatteredStructurePiece;
use pocketmine\level\generator\structure\StructureBuilder;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\utils\Random;

class SwampHut extends ScatteredStructurePiece {

	public function __construct(Vector3 $pos) {
		parent::__construct($pos, new Vector3(7, 5, 9));
	}

	public function generate(ChunkManager $level, Random $random) : void {
		$this->adjustHorizPos($level);

		$builder = new StructureBuilder($level, $this);

		// 小屋主体
		$builder->fill(new Vector3(1, 1, 2), new Vector3(5, 4, 7), BlockIds::PLANKS, 1, BlockIds::AIR, 0);
		$builder->fill(new Vector3(1, 1, 1), new Vector3(5, 1, 1), BlockIds::PLANKS, 1);
		$builder->fill(new Vector3(2, 1, 0), new Vector3(4, 1, 0), BlockIds::PLANKS, 1);
		$builder->fill(new Vector3(4, 2, 2), new Vector3(4, 3, 2), BlockIds::AIR);
		$builder->fill(new Vector3(5, 3, 4), new Vector3(5, 3, 5), BlockIds::AIR);
		$builder->setBlock(new Vector3(1, 3, 4), BlockIds::AIR);

		// 花盆
		$builder->setBlock(new Vector3(1, 3, 5), BlockIds::FLOWER_POT_BLOCK);
		//$nbt = CompoundTag::create()
		//    ->setShort("item", BlockIds::RED_MUSHROOM);
		//$builder->setTile(new Vector3(1, 3, 5), "FlowerPot", $nbt);

		// 栅栏
		$builder->setBlock(new Vector3(2, 3, 2), BlockIds::FENCE);
		$builder->setBlock(new Vector3(3, 3, 7), BlockIds::FENCE);

		// 屋顶
		$builder->fill(new Vector3(0, 4, 1), new Vector3(6, 4, 1), BlockIds::SPRUCE_WOOD_STAIRS, 2);
		$builder->fill(new Vector3(6, 4, 2), new Vector3(6, 4, 7), BlockIds::SPRUCE_WOOD_STAIRS, 1);
		$builder->fill(new Vector3(0, 4, 8), new Vector3(6, 4, 8), BlockIds::SPRUCE_WOOD_STAIRS, 3);
		$builder->fill(new Vector3(0, 4, 2), new Vector3(0, 4, 7), BlockIds::SPRUCE_WOOD_STAIRS, 0);

		// 支柱
		$builder->fill(new Vector3(1, 0, 2), new Vector3(1, 3, 2), BlockIds::LOG);
		$builder->fill(new Vector3(5, 0, 2), new Vector3(5, 3, 2), BlockIds::LOG);
		$builder->fill(new Vector3(1, 0, 7), new Vector3(1, 3, 7), BlockIds::LOG);
		$builder->fill(new Vector3(5, 0, 7), new Vector3(5, 3, 7), BlockIds::LOG);

		// 栅栏
		$builder->setBlock(new Vector3(1, 2, 1), BlockIds::FENCE);
		$builder->setBlock(new Vector3(5, 2, 1), BlockIds::FENCE);

		// 炼药锅
		$builder->setBlock(new Vector3(4, 2, 6), BlockIds::CAULDRON_BLOCK);
		//$builder->setTile(new Vector3(4, 2, 6), "Cauldron");

		// 工作台
		$builder->setBlock(new Vector3(3, 2, 6), BlockIds::CRAFTING_TABLE);

		// 地基支柱
		$builder->setBlockDownward(new Vector3(1, -1, 2), BlockIds::LOG);
		$builder->setBlockDownward(new Vector3(5, -1, 2), BlockIds::LOG);
		$builder->setBlockDownward(new Vector3(1, -1, 7), BlockIds::LOG);
		$builder->setBlockDownward(new Vector3(5, -1, 7), BlockIds::LOG);
	}
}
