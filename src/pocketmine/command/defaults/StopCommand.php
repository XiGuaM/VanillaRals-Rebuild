<?php

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\command\overload\CommandEnum;
use pocketmine\command\overload\CommandParameter;
use pocketmine\event\TranslationContainer;
use function implode;

class StopCommand extends VanillaCommand {

	/**
	 * StopCommand constructor.
	 */
	public function __construct($name){
		parent::__construct(
			$name,
			"%pocketmine.command.stop.description",
			"%pocketmine.command.stop.usage"
		);
		$this->setPermission("pocketmine.command.stop");

		$this->getOverload("default")->setParameter(0, new CommandParameter("args", CommandParameter::TYPE_ENUM, true, new CommandEnum(CommandEnum::TYPE_CUSTOM, ["force"])));
	}

	/**
	 * @return bool
	 */
	public function execute(CommandSender $sender, string $currentAlias, array $args){
		if(!$this->canExecute($sender)){
			return true;
		}
		Command::broadcastCommandMessage($sender, new TranslationContainer("commands.stop.start"));
		$restart = isset($args[0]) && strtolower($args[0]) === "force";
		if($restart){
			array_shift($args);
		}
		$msg = implode(" ", $args);
		$sender->getServer()->shutdown($restart, $msg);

		return true;
	}
}
