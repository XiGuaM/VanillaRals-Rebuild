<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\nether;

use pocketmine\block\Block;
use pocketmine\level\generator\object\common\OreType;
use pocketmine\level\generator\populator\common\OrePopulator as BaseOrePopulator;
use pocketmine\level\Level;

class OrePopulator extends BaseOrePopulator{

	/**
	 * @noinspection MagicMethodsValidityInspection
	 * @noinspection PhpMissingParentConstructorInspection
	 */
	public function __construct(int $world_height = Level::Y_MAX){
		$this->addOre(new OreType(Block::NETHER_QUARTZ_ORE, 0, 10, $world_height - (10 * ($world_height >> 7)), 13, Block::NETHERRACK), 16);
		//$this->addOre(new OreType(Block::MAGMA, 0, 26, 32 + (5 * ($world_height >> 7)), 32, Block::NETHERRACK), 16); 岩浆块1.1.3加入
	}
}
