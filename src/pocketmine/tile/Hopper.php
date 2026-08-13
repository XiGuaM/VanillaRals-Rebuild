<?php

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\block\Hopper as BlockHopper;
use pocketmine\entity\Item as EntityItem;
use pocketmine\inventory\HopperInventory;
use pocketmine\inventory\InventoryHolder;
use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Facing;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\Server;
use function count;

class Hopper extends Spawnable implements InventoryHolder, Container, Nameable {

	protected $inventory;
	protected $transferCooldown = 0;
	protected $area;

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);

		$this->inventory = new HopperInventory($this);

		if (isset($this->namedtag->TransferCooldown)) {
			$this->transferCooldown = $this->namedtag->TransferCooldown->getValue();
		}

		if(!isset($this->namedtag->Items) || !($this->namedtag->Items instanceof ListTag)){
			$this->namedtag->Items = new ListTag("Items", []);
			$this->namedtag->Items->setTagType(NBT::TAG_Compound);
		}

		for($i = 0; $i < $this->getSize(); ++$i){
			$this->inventory->setItem($i, $this->getItem($i));
		}

		$this->scheduleUpdate();
		$this->area = new AxisAlignedBB($this->x, $this->y + 1, $this->z, $this->x + 1, $this->y + 2, $this->z + 1);
	}

	public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->TransferCooldown = new IntTag("TransferCooldown", $this->transferCooldown);
		$this->namedtag->Items = new ListTag("Items", []);
		$this->namedtag->Items->setTagType(NBT::TAG_Compound);
		for($index = 0; $index < $this->getSize(); ++$index){
			$this->setItem($index, $this->inventory->getItem($index));
		}
	}

	public function getDefaultName() : string {
		return "Hopper";
	}

	public function getInventory() {
		return $this->inventory;
	}

	public function getRealInventory() {
		return $this->inventory;
	}

	public function getSize(){
		return 5;
	}

	public function getItem($index){
		$i = $this->getSlotIndex($index);
		if($i < 0){
			return Item::get(Item::AIR, 0, 0);
		}else{
			return Item::nbtDeserialize($this->namedtag->Items[$i]);
		}
	}

	public function setItem($index, Item $item){
		$i = $this->getSlotIndex($index);

		if($item->getId() === Item::AIR || $item->getCount() <= 0){
			if($i >= 0){
				unset($this->namedtag->Items[$i]);
			}
		}elseif($i < 0){
			for($i = 0; $i <= $this->getSize(); ++$i){
				if(!isset($this->namedtag->Items[$i])){
					break;
				}
			}
			$this->namedtag->Items[$i] = $item->nbtSerialize($index);
		}else{
			$this->namedtag->Items[$i] = $item->nbtSerialize($index);
		}

		return true;
	}

	protected function getSlotIndex($index){
		foreach($this->namedtag->Items as $i => $slot){
			if((int) $slot["Slot"] === (int) $index){
				return (int) $i;
			}
		}

		return -1;
	}

	public function onUpdate(){
		if ($this->closed) {
			return false;
		}

		$block = $this->getBlock();
		if (!($block instanceof BlockHopper)) {
			return false;
		}

		if ($block->isRedstoneLocked()) {
			return true;
		}

		$entities = $this->getLevel()->getNearbyEntities($this->area);
		for ($i = 0; $i < count($entities); ++$i) {
			$entity = $entities[$i];
			if (!($entity instanceof EntityItem)) {
				continue;
			}

			$item = $entity->getItem();
			if (!$this->getInventory()->canAddItem($item)) {
				continue;
			}

			$this->getInventory()->addItem($item);
			$entity->kill();
		}

		$time = Server::getInstance()->getTick();
		if ($time % 8 != 0) {
			return true;
		}

		if ($this->transferCooldown == $time) {
			return true;
		}
		$this->transferCooldown = $time;

		$side = $this->getSide(Facing::DOWN);
		$tile = $this->getLevel()->getTile($side);
		if ($tile instanceof Hopper) {
			$tile->onUpdate();
		}

		$side = $this->getSide($block->getFace());
		$tile = $this->getLevel()->getTile($side);
		if ($tile != null && $tile instanceof InventoryHolder) {
			if ($tile instanceof Hopper) {
				if (count($this->getInventory()->getContents()) > 0 && count($tile->getInventory()->getContents()) == 0) {
					$tile->onUpdate();
				}
			}
			$hopper = $this->getInventory();
			$inventory = $tile->getInventory();
			for ($i = 0; $i < $hopper->getSize(); ++$i) {
				$item = $hopper->getItem($i);
				if ($item->getId() == 0) {
					continue;
				}

				$cloneItem = clone $item;
				$cloneItem->setCount(1);
				if ($tile instanceof Furnace) {
					$slot = 0;
					if ($block->getFace() != Facing::DOWN) {
						$slot = 1;
					}
					$it = $inventory->getItem($slot);
					if ($it->getId() != 0) {
						if (!$cloneItem->equals($it)) {
							continue;
						}

						if ($it->getCount() >= 64) {
							continue;
						}
						$it->setCount($it->getCount() + 1);
					} else {
						$it = $cloneItem;
					}

					$inventory->setItem($slot, $it);
					$item->setCount($item->getCount() - 1);
					$hopper->setItem($i, $item);
					break;
				} else {
					if (!$inventory->canAddItem($cloneItem)) {
						continue;
					}
				}

				$inventory->addItem($cloneItem);
				$item->setCount($item->getCount() - 1);
				$hopper->setItem($i, $item);
				break;
			}
		}

		$side = $this->getSide(Facing::UP);
		$tile = $this->getLevel()->getTile($side);
		if ($tile != null && $tile instanceof InventoryHolder) {
			$hopper = $this->getInventory();
			$inventory = $tile->getInventory();
			if ($tile instanceof Furnace) {
				$item = $inventory->getResult();
				if ($item->getId() == 0) {
					return true;
				}

				$cloneItem = clone $item;
				$cloneItem->setCount(1);
				if (!$hopper->canAddItem($cloneItem)) {
					return true;
				}

				$hopper->addItem($cloneItem);
				$item->setCount($item->getCount() - 1);
				$inventory->setResult($item);
				return true;
			}

			for ($i = 0; $i < $inventory->getSize(); ++$i) {
				$item = $inventory->getItem($i);
				if ($item->getId() == 0) {
					continue;
				}

				$cloneItem = clone $item;
				$cloneItem->setCount(1);
				if (!$hopper->canAddItem($cloneItem)) {
					continue;
				}

				$hopper->addItem($cloneItem);
				$item->setCount($item->getCount() - 1);
				$inventory->setItem($i, $item);
				break;
			}
		}
		return true;
	}

	public function getName() : string{
		return isset($this->namedtag->CustomName) ? $this->namedtag->CustomName->getValue() : "Hopper";
	}

	public function hasName(){
		return isset($this->namedtag->CustomName);
	}

	public function setName($str){
		if($str === ""){
			unset($this->namedtag->CustomName);
			return;
		}
		$this->namedtag->CustomName = new StringTag("CustomName", $str);
	}

	public function getSpawnCompound(){
		$c = new CompoundTag("", [
			new StringTag("id", Tile::HOPPER),
			new IntTag("x", (int) $this->x),
			new IntTag("y", (int) $this->y),
			new IntTag("z", (int) $this->z),
			new IntTag("TransferCooldown", $this->transferCooldown)
		]);

		if($this->hasName()){
			$c->CustomName = $this->namedtag->CustomName;
		}

		return $c;
	}
}
