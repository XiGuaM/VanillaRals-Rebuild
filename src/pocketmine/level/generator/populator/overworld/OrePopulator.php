<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\overworld;

use pocketmine\block\Block;
use pocketmine\block\Stone;
use pocketmine\level\generator\object\common\OreType;
use pocketmine\level\generator\populator\common\OrePopulator as BaseOrePopulator;

class OrePopulator extends BaseOrePopulator{

	/**
	 * Creates a populator for dirt, gravel, andesite, diorite, granite; and coal, iron, gold,
	 * redstone, diamond and lapis lazuli ores.
	 */
	public function __construct(){
		$this->addOre(new OreType(Block::DIRT, 0, 0, 256, 32), 10);
		$this->addOre(new OreType(Block::GRAVEL, 0, 0, 256, 32), 8);
		$this->addOre(new OreType(Block::STONE, Stone::GRANITE, 0, 80, 32), 10);
		$this->addOre(new OreType(Block::STONE, Stone::DIORITE, 0, 80, 32), 10);
		$this->addOre(new OreType(Block::STONE, Stone::ANDESITE, 0, 80, 32), 10);
		$this->addOre(new OreType(Block::COAL_ORE, 0, 0, 128, 16), 20);
		$this->addOre(new OreType(Block::IRON_ORE, 0, 0, 64, 8), 20);
		$this->addOre(new OreType(Block::GOLD_ORE, 0, 0, 32, 8), 2);
		$this->addOre(new OreType(Block::REDSTONE_ORE, 0, 0, 16, 7), 8);
		$this->addOre(new OreType(Block::DIAMOND_ORE, 0, 0, 16, 7), 1);
		$this->addOre(new OreType(Block::LAPIS_ORE, 0, 16, 16, 6), 1);
	}
}
