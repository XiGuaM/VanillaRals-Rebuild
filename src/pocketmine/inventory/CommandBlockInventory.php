<?php

declare(strict_types=1);

namespace pocketmine\inventory;

use pocketmine\event\inventory\InventoryOpenEvent;
use pocketmine\item\Item;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\ContainerClosePacket;
use pocketmine\network\mcpe\protocol\ContainerOpenPacket;
use pocketmine\Player;
use pocketmine\tile\CommandBlock;

class CommandBlockInventory implements Inventory {

	/** @var InventoryType */
	protected $type;
	/** @var InventoryHolder */
	protected $holder;

	public function __construct(CommandBlock $holder){
		$this->type = InventoryType::get(InventoryType::COMMAND_BLOCK);
		$this->holder = $holder;
	}

	public function __destruct(){
		$this->holder = null;
	}

	public function getSize(){
		return 0;
	}

	public function getMaxStackSize(){
		return 0;
	}

	public function setMaxStackSize($size){
	}

	public function getName(){
		return "";
	}

	public function getTitle(){
		return "";
	}

	public function getItem($index){
		return null;
	}

	public function setItem($index, Item $item){
		return false;
	}

	public function addItem(...$slots){
		return [];
	}

	public function canAddItem(Item $item){
		return false;
	}

	public function removeItem(...$slots){
		return [];
	}

	public function getContents(){
		return [];
	}

	public function setContents(array $items){
	}

	public function sendContents($target){
	}

	public function sendSlot($index, $target){
	}

	public function contains(Item $item){
		return false;
	}

	public function all(Item $item){
		return [];
	}

	public function first(Item $item){
		return -1;
	}

	public function firstEmpty(){
		return -1;
	}

	public function remove(Item $item){
	}

	public function clear($index){
		return false;
	}

	public function clearAll(){
	}

	public function getViewers(){
		return [];
	}

	public function getType(){
		return $this->type;
	}

	public function getHolder(){
		return $this->holder;
	}

	public function onSlotChange($index, $before, $send){
	}

	/**
	 * @return bool
	 */
	public function open(Player $who){
		$who->getServer()->getPluginManager()->callEvent($ev = new InventoryOpenEvent($this, $who));
		if($ev->isCancelled()){
			return false;
		}
		$this->onOpen($who);

		return true;
	}

	/**
	 * @return mixed|void
	 */
	public function close(Player $who){
		$this->onClose($who);
	}

	public function onOpen(Player $who){
		if ($who->isOp() && $who->isCreative()) {
			$pk = new ContainerOpenPacket();
			$pk->windowid = $who->getWindowId($this);
			$pk->type = $this->getType()->getNetworkType();
			$holder = $this->getHolder();
			if($holder instanceof Vector3){
				$pk->x = $holder->getX();
				$pk->y = $holder->getY();
				$pk->z = $holder->getZ();
			}else{
				$pk->x = $pk->y = $pk->z = 0;
			}
			$who->dataPacket($pk);
		}
	}

	public function onClose(Player $who){
		$pk = new ContainerClosePacket();
		$pk->windowid = $who->getWindowId($this);
		$who->dataPacket($pk);
	}
}
