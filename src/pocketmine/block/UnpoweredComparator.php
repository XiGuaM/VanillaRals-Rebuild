<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Facing;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\protocol\LevelEventPacket;
use pocketmine\Player;
use pocketmine\tile\Tile;

class UnpoweredComparator extends RedstoneDiode {

	protected $id = self::UNPOWERED_COMPARATOR_BLOCK;

	public function getName() : string
	{
		return "Unpowered Comparator";
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$under = $this->getSide(Facing::DOWN);
		if (!$under->isSolid() || $under->isTransparent()) {
			return false;
		}
		$faces = [
			0 => 1,
			1 => 2,
			2 => 3,
			3 => 0
		];
		$this->setDamage($faces[$player instanceof Player ? $player->getDirection() : 0]);
		$this->level->setBlock($this, $this);
		$this->createTile($item);
		$this->updateAroundDiodeRedstone($this);
		return true;
	}

	protected function createTile(Item $item){
		$nbt = new CompoundTag("", [
			new StringTag("id", Tile::COMPARATOR),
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

		return Tile::createTile(Tile::COMPARATOR, $this->getLevel(), $nbt);
	}

	public function onActivate(Item $item, Player $player = null) {
		if ($this->getDamage() >= 4) {
			$this->setDamage($this->getDamage() - 4);
			$this->level->broadcastLevelEvent($this, LevelEventPacket::EVENT_REDSTONE_TRIGGER, 500);
		} else {
			$this->setDamage($this->getDamage() + 4);
			$this->level->broadcastLevelEvent($this, LevelEventPacket::EVENT_REDSTONE_TRIGGER, 550);
		}
		$this->level->setBlock($this, $this);
		$this->onRedstoneUpdate();
		return true;
	}

	public function onUpdate($type) {
		if ($type == Level::BLOCK_UPDATE_SCHEDULED) {
			$comparator = $this->getLevel()->getTile($this);
			$power = $comparator->recalculateOutputPower();
			$comparator->setOutputSignal($power);
			if ($this->getOutputPower() <= 0) {
				return false;
			}
			$this->getLevel()->setBlock($this, new PoweredComparator($this->getDamage()));
			$this->updateAroundDiodeRedstone($this);
		}
		return false;
	}

	public function isComparisonMode() : bool {
		return $this->getDamage() < 4;
	}

	public function isSubtractionMode() : bool {
		return $this->getDamage() >= 4;
	}

	public function getOutputPower() : int {
		return $this->getLevel()->getTile($this)->getOutputSignal();
	}

	public function onRedstoneUpdate() {
		$comparator = $this->getLevel()->getTile($this);
		if ($comparator->getOutputSignal() == $comparator->recalculateOutputPower()) {
			return;
		}
		$this->level->scheduleUpdate($this, 2);
	}

	public function getDrops(Item $item) : array{
		return [
			[Item::COMPARATOR, 0, 1],
		];
	}
}
