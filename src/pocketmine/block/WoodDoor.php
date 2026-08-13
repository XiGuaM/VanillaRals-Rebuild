<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\item\Tool;
use pocketmine\level\sound\DoorSound;
use pocketmine\math\Facing;

class WoodDoor extends Door implements IRedstone {
	use RedstoneTrait;

	protected $id = self::WOOD_DOOR_BLOCK;

	/**
	 * WoodDoor constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "Wood Door Block";
	}

	public function canBeActivated() : bool{
		return true;
	}

	/**
	 * @return int
	 */
	public function getHardness(){
		return 3;
	}

	/**
	 * @return int
	 */
	public function getToolType(){
		return Tool::TYPE_AXE;
	}

	public function getDrops(Item $item) : array{
		return [
			[Item::WOODEN_DOOR, 0, 1],
		];
	}

	public function getStrongPower(int $face) : int {
		return 0;
	}

	public function getWeakPower(int $face) : int {
		return 0;
	}

	public function isPowerSource() : bool {
		return false;
	}

	public function onRedstoneUpdate() {
		if (($this->getDamage() & 0x08) === 0x08) {
			$up = $this;
			$down = $this->getSide(Facing::DOWN);
		} else {
			$up = $this->getSide(Facing::UP);
			$down = $this;
		}

		if ($this->isBlockPowered($up->asVector3()) || $this->isBlockPowered($down->asVector3())) {
			if (($up->getDamage() & 0x02) != 0x02 && ($down->getDamage() & 0x04) != 0x04) {
				$up->setDamage($up->getDamage() ^ 0x02);
				$down->setDamage($down->getDamage() ^ 0x04);
				$this->level->addSound(new DoorSound($this));
			} elseif (($up->getDamage() & 0x02) != 0x02) {
				$up->setDamage($up->getDamage() ^ 0x02);
			}
		} else {
			if (($up->getDamage() & 0x02) == 0x02 && ($down->getDamage() & 0x04) == 0x04) {
				$up->setDamage($up->getDamage() ^ 0x02);
				$down->setDamage($down->getDamage() ^ 0x04);
				$this->level->addSound(new DoorSound($this));
			}
		}

		$this->level->setBlock($up, $up, true);
		$this->level->setBlock($down, $down, true);
	}
}
