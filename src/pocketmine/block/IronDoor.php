<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\item\Tool;
use pocketmine\level\sound\DoorSound;
use pocketmine\math\Facing;
use pocketmine\Player;

class IronDoor extends Door implements IRedstone {
	use RedstoneTrait;

	protected $id = self::IRON_DOOR_BLOCK;

	/**
	 * IronDoor constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "Iron Door Block";
	}

	/**
	 * @return int
	 */
	public function getToolType(){
		return Tool::TYPE_PICKAXE;
	}

	/**
	 * @return int
	 */
	public function getHardness(){
		return 5;
	}

	public function getDrops(Item $item) : array{
		if($item->isPickaxe() >= 1){
			return [
				[Item::IRON_DOOR, 0, 1],
			];
		}else{
			return [];
		}
	}

	public function onActivate(Item $item, Player $player = null) {
		return true;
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
