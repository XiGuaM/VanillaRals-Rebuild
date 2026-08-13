<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\item\Tool;
use pocketmine\level\Level;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\Player;
use pocketmine\tile\Dispenser as TileDispenser;
use pocketmine\tile\Tile;

class Dispenser extends Solid implements IRedstone {
	use RedstoneTrait;

	protected $id = self::DISPENSER;

	/**
	 * Dispenser constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	public function canBeActivated() : bool{
		return true;
	}

	/**
	 * @return float
	 */
	public function getHardness(){
		return 3.5;
	}

	public function getName() : string{
		return "Dispenser";
	}

	/**
	 * @return int
	 */
	public function getToolType(){
		return Tool::TYPE_PICKAXE;
	}

	/**
	 * @param int   $face
	 * @param float $fx
	 * @param float $fy
	 * @param float $fz
	 *
	 * @return bool
	 */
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
			new ListTag("Items", []),
			new StringTag("id", Tile::DISPENSER),
			new IntTag("x", $this->x),
			new IntTag("y", $this->y),
			new IntTag("z", $this->z)
		]);
		$nbt->Items->setTagType(NBT::TAG_Compound);

		if($item->hasCustomName()){
			$nbt->CustomName = new StringTag("CustomName", $item->getCustomName());
		}

		if($item->hasCustomBlockData()){
			foreach($item->getCustomBlockData() as $key => $v){
				$nbt->{$key} = $v;
			}
		}

		return Tile::createTile(Tile::DISPENSER, $this->getLevel(), $nbt);
	}

	public function onActivate(Item $item, Player $player = null){
		if($player instanceof Player){
			$tile = $this->getLevel()->getTile($this);
			$dispenser = null;
			if($tile instanceof TileDispenser){
				$dispenser = $tile;
			}else{
				$dispenser = $this->createTile($item);
			}

			if($player->isCreative() && $player->getServer()->limitedCreative){
				return true;
			}

			if($player->isOp()){
				$player->addWindow($dispenser->getInventory());
			}
		}

		return true;
	}

	public function onUpdate($type) {
		if ($type == Level::BLOCK_UPDATE_SCHEDULED) {
			$dispenser = $this->getLevel()->getTile($this);
			$dispenser->activate();
			return Level::BLOCK_UPDATE_SCHEDULED;
		}
		return false;
	}

	public function isActivated($from = null) {
		return $this->getDamage() >= 8;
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
		if ($this->isActivated()) {
			if ($this->isBlockPowered($this->asVector3())) {
				return;
			}
			$this->setDamage($this->getDamage() - 8);
			$this->level->setBlock($this, $this);
		} else {
			if (!$this->isBlockPowered($this->asVector3())) {
				return;
			}
			$this->setDamage($this->getDamage() + 8);
			$this->level->setBlock($this, $this);
			$this->level->scheduleUpdate($this, 4);
		}
	}
}
