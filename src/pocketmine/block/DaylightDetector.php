<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\Player;
use pocketmine\tile\Tile;

class DaylightDetector extends DaylightSensor implements IRedstone {
	use RedstoneTrait;

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$this->getLevel()->setBlock($this, $this, true, true);
		$this->createTile($item);
		return true;
	}

	protected function createTile(Item $item){
		$nbt = new CompoundTag("", [
			new StringTag("id", Tile::DAY_LIGHT_DETECTOR),
			new IntTag("x", $this->x),
			new IntTag("y", $this->y),
			new IntTag("z", $this->z)
		]);

		if($item->hasCustomName()){
			$nbt->CustomName = new StringTag("CustomName", $item->getCustomName());
		}

		if($item->hasCustomBlockData()){
			foreach($item->getCustomBlockData() as $key => $v){
				$nbt->{$key} = $v;
			}
		}

		return Tile::createTile(Tile::DAY_LIGHT_DETECTOR, $this->getLevel(), $nbt);
	}

	public function onActivate(Item $item, Player $player = null) {
		$this->getLevel()->setBlock($this, new DaylightDetectorInverted(), true, true);
		$this->getLevel()->getBlock($this)->updatePower();
		return true;
	}

	public function onBreak(Item $item) {
		$this->getLevel()->setBlock($this, Block::get(Block::AIR));
		$this->updateAroundRedstone($this);
		return true;
	}

	public function updatePower() {
		$power = $this->getLevel()->getTile($this)->getPower();
		$this->setDamage($power);
		$this->getLevel()->setBlock($this, $this);
		$this->updateAroundRedstone($this);
	}

	public function getStrongPower(int $face) : int {
		return 0;
	}

	public function getWeakPower(int $face) : int {
		return $this->getDamage();
	}

	public function isPowerSource() : bool {
		return $this->getDamage() > 0;
	}

	public function onRedstoneUpdate() {
	}
}
