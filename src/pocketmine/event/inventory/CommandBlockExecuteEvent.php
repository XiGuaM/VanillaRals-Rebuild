<?php

declare(strict_types=1);

namespace pocketmine\event\inventory;

use pocketmine\event\Cancellable;
use pocketmine\inventory\CommandBlockInventory;

class CommandBlockExecuteEvent extends InventoryEvent implements Cancellable {

	public static $handlerList = null;
	protected $inventory;
	private $command;

	/**
	 * CommandBlockInventory constructor.
	 */
	public function __construct(CommandBlockInventory $inventory, string $command){
		parent::__construct($inventory);
		$this->inventory = $inventory;
		$this->command = $command;
	}

	/**
	 * @return EventName|string
	 */
	public function getName(){
		return "CommandBlockExecuteEvent";
	}
	
	public function getCommand() : string{
		return $this->command;
	}
	
    public function setCommand(string $command){
	    $this->command = $command;
	}
}
