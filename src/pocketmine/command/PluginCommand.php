<?php

declare(strict_types=1);

namespace pocketmine\command;

use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\plugin\Plugin;

class PluginCommand extends Command implements PluginIdentifiableCommand {

	/** @var CommandExecutor */
	private $executor;

	/**
	 * @param string $name
	 */
	public function __construct($name, private Plugin $owningPlugin){
		parent::__construct($name);
		$this->executor = $this->owningPlugin;
		$this->usageMessage = "";
	}

	/**
	 * @return bool
	 */
	public function execute(CommandSender $sender, string $commandLabel, array $args){

		if(!$this->owningPlugin->isEnabled()){
			return false;
		}

		if(!$this->canExecute($sender)){
			return false;
		}

		$success = $this->executor->onCommand($sender, $this, $commandLabel, $args);

		if(!$success && $this->usageMessage !== ""){
			throw new InvalidCommandSyntaxException();
		}

		return $success;
	}

	/**
	 * @return CommandExecutor|Plugin
	 */
	public function getExecutor(){
		return $this->executor;
	}

	public function setExecutor(CommandExecutor $executor){
		$this->executor = ($executor != null) ? $executor : $this->owningPlugin;
	}

	/**
	 * @return Plugin
	 */
	public function getPlugin(){
		return $this->owningPlugin;
	}
}
