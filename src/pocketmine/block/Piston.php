<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\math\Facing;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\Player;
use pocketmine\tile\Tile;
use function count;

class Piston extends Solid implements IRedstone {
	use RedstoneTrait;

	protected $id = self::PISTON;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string {
		return "Piston";
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$damage = 0;
		if($player !== null) {
			$faces = [5, 3, 4, 2];
			$damage = $faces[$player->getDirection()];
			if ($player->getPitch() > 45) {
				$damage = 1;
			} elseif ($player->getPitch() < -45) {
				$damage = 0;
			}
		}
		$this->setDamage($damage);
		$this->getLevel()->setBlock($this, $this, true, true);
		$this->createTile($item);
		return true;
	}

	protected function createTile(Item $item){
		$nbt = new CompoundTag("", [
			new StringTag("id", Tile::PISTON_ARM),
			new IntTag("x", $this->x),
			new IntTag("y", $this->y),
			new IntTag("z", $this->z),
			new ByteTag("Sticky", $this->isSticky() ? 1 : 0)
		]);

		if($item->hasCustomName()){
			$nbt->CustomName = new StringTag("CustomName", $item->getCustomName());
		}

		if($item->hasCustomBlockData()){
			foreach($item->getCustomBlockData() as $key => $v){
				$nbt->{$key} = $v;
			}
		}

		return Tile::createTile(Tile::PISTON_ARM, $this->getLevel(), $nbt);
	}

	public function isSticky() : bool {
		return false;
	}

	public function getFace() : int {
		$damage = $this->getDamage();
		if ($damage == Facing::UP || $damage == Facing::DOWN) {
			return $damage;
		}
		return Facing::opposite($damage);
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
		$power = $this->isBlockPowered($this->asVector3(), $this->getFace());
		if (!$power) {
			$direction = Facing::HORIZONTAL;
			for ($i = 0; $i < count($direction); ++$i) {
				$face = $direction[$i];
				if ($face == $this->getFace()) {
					continue;
				}

				$block = $this->getSide($face);
				if ($block instanceof RedstoneWire && $block->getDamage() > 0) {
					$power = true;
				}
			}
		}
		$tile = $this->getLevel()->getTile($this);
		if($tile instanceof \pocketmine\tile\PistonArm) $tile->extend($power);
	}
}
