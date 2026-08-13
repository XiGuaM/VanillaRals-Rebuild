<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object;

use pocketmine\block\Block;
use pocketmine\block\Flowable;
use pocketmine\level\ChunkManager;
use pocketmine\level\Level;
use pocketmine\utils\Random;

abstract class TerrainObject{

	/**
	 * Removes weak blocks like grass, shrub, flower or mushroom directly above the given block, if present.
	 * Does not drop an item.
	 *
	 * @return bool whether a block was removed; false if none was present
	 */
	public static function killWeakBlocksAbove(ChunkManager $world, int $x, int $y, int $z) : bool{
		$cur_y = $y + 1;
		$changed = false;

		while($cur_y < Level::Y_MAX){
			$block = $world->getBlockIdAt($x, $cur_y, $z);
			if(!(Block::get($block) instanceof Flowable)){
				break;
			}
			$world->setBlockIdAt($x, $cur_y, $z, Block::AIR);
			$changed = true;
			++$cur_y;
		}

		return $changed;
	}

	/**
	 * Generates this feature.
	 *
	 * @param ChunkManager $world    the world to generate in
	 * @param Random       $random   the PRNG that will choose the size and a few details of the shape
	 * @param int          $source_x the base X coordinate
	 * @param int          $source_y the base Y coordinate
	 * @param int          $source_z the base Z coordinate
	 * @return bool if successfully generated
	 */
	abstract public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool;
}
