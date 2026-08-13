<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\item\Tool;
use pocketmine\level\Level;
use pocketmine\math\Facing;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\Player;
use pocketmine\tile\Observer as TileObserver;
use pocketmine\tile\Tile;

class Observer extends Solid implements IRedstone {
	use RedstoneTrait;

	protected $id = self::OBSERVER;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string {
		return "Observer";
	}

	public function getHardness() : float {
		return 3.5;
	}

	public function getToolType() : int{
		return Tool::TYPE_PICKAXE;
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$damage = 0;
		if($player !== null) {
			$faces = [5, 3, 4, 2];
			$damage = $faces[$player->getDirection()];
			if ($player->getPitch() > 45) {
				$damage = 0;
			} elseif ($player->getPitch() < -45) {
				$damage = 1;
			}
		}
		$this->setDamage($damage);
		$this->getLevel()->setBlock($this, $this, true, true);
		$this->createTile($item);
		return true;
	}

	protected function createTile(Item $item){
		$nbt = new CompoundTag("", [
			new StringTag("id", Tile::OBSERVER),
			new IntTag("x", $this->x),
			new IntTag("y", $this->y),
			new IntTag("z", $this->z),
			new IntTag("runtimeId", $this->getSide($this->getInputFace())->getRuntimeId())
		]);
		return Tile::createTile(Tile::OBSERVER, $this->getLevel(), $nbt);
	}

	public function onBreak(Item $item) {
		$this->getLevel()->setBlock($this, Block::get(Block::AIR));
		$this->updateAroundDiodeRedstone($this);
		return true;
	}

	public function onUpdate($type) {
		if ($type == Level::BLOCK_UPDATE_NORMAL) {
			$runtimeId = $this->getSide($this->getInputFace())->getRuntimeId();
			$observer = $this->getLevel()->getTile($this);
			if ((!$observer instanceof TileObserver) || $observer->getSideRuntimeId() == $runtimeId) {
				return false;
			}
			$observer->setSideRuntimeId($runtimeId);
			$this->level->scheduleUpdate($this, 2);
			return Level::BLOCK_UPDATE_NORMAL;
		} elseif ($type == Level::BLOCK_UPDATE_SCHEDULED) {
			$this->setDamage($this->getDamage() ^ 0x08);
			$this->getLevel()->setBlock($this, $this);
			$this->updateAroundDiodeRedstone($this);
			if ($this->isActivated()) {
				$this->level->scheduleUpdate($this, 2);
			}
			return Level::BLOCK_UPDATE_SCHEDULED;
		}
		return false;
	}

	public function getInputFace() : int {
		$damage = $this->getDamage();
		if ($this->isActivated()) {
			$damage -= 8;
		}
		return $damage;
	}

	public function getOutputFace() : int {
		return Facing::opposite($this->getInputFace());
	}

	public function isActivated(Block $from = null) {
		return $this->getDamage() >= 8;
	}

	public function getStrongPower(int $face) : int {
		if ($this->isActivated() && $this->getInputFace() == $face) {
			return 15;
		}
		return 0;
	}

	public function getWeakPower(int $face) : int {
		if ($this->isActivated() && $this->getInputFace() == $face) {
			return 15;
		}
		return 0;
	}

	public function isPowerSource() : bool {
		return $this->isActivated();
	}

	public function onRedstoneUpdate() {
	}
}
