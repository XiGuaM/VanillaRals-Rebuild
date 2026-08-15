<?php

declare(strict_types=1);

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
*/

namespace pocketmine\block;

use pocketmine\entity\Entity;
use pocketmine\entity\Living;
use pocketmine\item\Item;
use pocketmine\item\Tool;
use pocketmine\level\Level;
use pocketmine\math\AxisAlignedBB;

class Farmland extends Solid {

	protected $id = self::FARMLAND;

	/**
	 * Farmland constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "Farmland";
	}

	/**
	 * @return float
	 */
	public function getHardness(){
		return 0.6;
	}

	/**
	 * @return int
	 */
	public function getToolType(){
		return Tool::TYPE_SHOVEL;
	}

	/**
	 * @return AxisAlignedBB
	 */
	protected function recalculateBoundingBox(){
		return new AxisAlignedBB(
			$this->x,
			$this->y,
			$this->z,
			$this->x + 1,
			$this->y + 0.9375,
			$this->z + 1
		);
	}

	/**
	 * 耕地水分/耐久：随机 tick 时，周围 4 格内有水则保持湿润，否则水分递减；
	 * 完全干燥且上方无作物时退化回泥土。
	 */
	public function onUpdate($type){
		if($type === Level::BLOCK_UPDATE_RANDOM){
			$hydrated = false;
			for($dx = -4; $dx <= 4 && !$hydrated; ++$dx){
				for($dz = -4; $dz <= 4; ++$dz){
					$b = $this->getLevel()->getBlock($this->x + $dx, $this->y, $this->z + $dz);
					if($b->getId() === self::WATER || $b->getId() === self::STILL_WATER){
						$hydrated = true;
						break;
					}
					$up = $this->getLevel()->getBlock($this->x + $dx, $this->y + 1, $this->z + $dz);
					if($up->getId() === self::WATER || $up->getId() === self::STILL_WATER){
						$hydrated = true;
						break;
					}
				}
			}
			if($hydrated){
				if($this->meta < 7){
					$this->getLevel()->setBlock($this, Block::get(self::FARMLAND, 7), true, true);
				}
			}elseif($this->meta > 0){
				$this->getLevel()->setBlock($this, Block::get(self::FARMLAND, $this->meta - 1), true, true);
			}elseif($this->getSide(1)->getId() === self::AIR){
				// 完全干燥且上方为空 → 退化回泥土
				$this->getLevel()->setBlock($this, new Dirt(), true, true);
			}
			return Level::BLOCK_UPDATE_RANDOM;
		}

		return false;
	}

	/**
	 * 被实体（玩家/生物）下落踩踏时退化回泥土。
	 */
	public function onEntityCollide(Entity $entity){
		if($entity instanceof Living && $entity->motionY < -0.4){
			$this->getLevel()->setBlock($this, new Dirt(), true, true);
		}
	}

	public function getDrops(Item $item) : array{
		return [
			[Item::DIRT, 0, 1],
		];
	}
}
