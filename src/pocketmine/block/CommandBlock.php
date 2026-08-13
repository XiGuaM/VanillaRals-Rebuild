<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\Player;
use pocketmine\tile\CommandBlock as TileCommandBlock;
use pocketmine\tile\Tile;

class CommandBlock extends Solid implements IRedstone {
	use RedstoneTrait;

	protected $id = self::COMMAND_BLOCK;

	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	public function canBeActivated() : bool{
		return true;
	}

	public function getName() : string{
		return "Impulse Command Block";
	}

	public function getHardness(){
		return -1;
	}

	public function getResistance(){
		return 6000000;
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
			new StringTag("id", Tile::COMMAND_BLOCK),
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

		return Tile::createTile(Tile::COMMAND_BLOCK, $this->getLevel(), $nbt);
	}

	public function onActivate(Item $item, Player $player = null){
		if($player instanceof Player){
			$tile = $this->getLevel()->getTile($this);
			$commandBlock = null;
			if($tile instanceof TileCommandBlock){
				$commandBlock = $tile;
			}else{
				$commandBlock = $this->createTile($item);
			}

			if($player->isCreative() && $player->getServer()->limitedCreative){
				return true;
			}

			if($player->isOp()){
				$player->addWindow($commandBlock->getInventory());
			}
		}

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
		$tile = $this->getLevel()->getTile($this);
		$power = $this->isBlockPowered($this->asVector3());
		if ($power && !$tile->isPowered()) {
			$tile->setPowered(true);
			if ($tile->getMode() == 0) {
				$tile->trigger();
			}
		} elseif (!$power) {
			$tile->setPowered(false);
		}
	}

	public function getDrops(Item $item) : array{
		return [];
	}

	public function getBlockFace() : int{
		return $this->meta & 0x07;
	}
}
