<?php

declare(strict_types=1);

/**
 * Command handling related classes
 */

namespace pocketmine\command;

use pocketmine\command\overload\CommandEnum;
use pocketmine\command\overload\CommandOverload;
use pocketmine\command\overload\CommandParameter;
use pocketmine\event\TextContainer;
use pocketmine\event\TimingsHandler;
use pocketmine\event\TranslationContainer;
use pocketmine\Server;
use pocketmine\utils\TextFormat;
use function count;
use function explode;
use function str_replace;
use function strlen;

abstract class Command implements \Stringable {

	/** @var string */
	private $name;

	/** @var string */
	private $nextLabel;

	/** @var string */
	private $label;

	/** @var string[] */
	private $aliases = [];

	/** @var string[] */
	private $activeAliases = [];

	/** @var CommandMap */
	private $commandMap = null;

	/** @var string */
	protected $description = "";

	/** @var string */
	protected $usageMessage;

	/** @var string */
	private $permissionMessage = null;

	protected $pocketminePermission = null;

	private $permissionLevel = 0;

	/** @var TimingsHandler */
	public $timings;

	/** @var CommandOverload[] */
	public $overloads = [];

	/**
	 * @param string   $name
	 * @param string   $description
	 * @param string   $usageMessage
	 * @param string[] $aliases
	 */
	public function __construct($name, $description = "", $usageMessage = null, array $aliases = [], array $overloads = []){
		$this->name = $this->nextLabel = $this->label = $name;
		$this->setDescription($description);
		$this->usageMessage = $usageMessage === null ? "/" . $name : $usageMessage;
		$this->setAliases($aliases);
		$this->timings = new TimingsHandler("** Command: " . $name);

		if(count($overloads) == 0){
			self::getCommandSettings($this);
		}else{
			$this->overloads = $overloads;
		}
	}

	public function getOverloads() : array{
		return $this->overloads;
	}

	public function addOverload(CommandOverload $overload){
		$this->overloads[$overload->getName()] = $overload;
	}

	public function getOverload(string $name){
		return $this->overloads[$name] ?? null;
	}

	/**
	 * @param string[] $args
	 *
	 * @return mixed
	 */
	public abstract function execute(CommandSender $sender, string $commandLabel, array $args);

	public function getName() : string{
		return $this->name;
	}

	/**
	 * @return string
	 */
	public function getPermission(){
		return $this->pocketminePermission ?? null;
	}

	/**
	 * @param string|null $permission
	 */
	public function setPermission($permission){
		if($permission !== null){
			$this->pocketminePermission = $permission;
		}else{
			unset($this->pocketminePermission);
		}
	}

	public function getPermissionLevel() : int{
		return $this->permissionLevel;
	}

	public function setPermissionLevel(int $level){
		$this->permissionLevel = $level;
	}

	public function canExecute(CommandSender $target) : bool{
		if($this->scanPermission($target)){
			return true;
		}

		if($this->permissionMessage === null){
			$target->sendMessage($target->getServer()->getLanguage()->translateString(TextFormat::RED . "%commands.generic.permission"));
		}elseif($this->permissionMessage !== ""){
			$target->sendMessage(str_replace("<permission>", $this->getPermission(), $this->permissionMessage));
		}

		return false;
	}

	public function scanPermission(CommandSender $target) : bool{
		if(($perm = $this->getPermission()) === null || $perm === ""){
			return true;
		}

		foreach(explode(";", $perm) as $permission){
			if($target->hasPermission($permission)){
				return true;
			}
		}

		return false;
	}

	/**
	 * @deprecated
	 */
	public function testPermission(CommandSender $sender) : bool{
		return $this->canExecute($sender);
	}

	/**
	 * @deprecated
	 */
	public function testPermissionSilent(CommandSender $sender) : bool{
		return $this->scanPermission($sender);
	}

	/**
	 * @return string
	 */
	public function getLabel(){
		return $this->label;
	}

	/**
	 * @return bool
	 */
	public function setLabel($name){
		$this->nextLabel = $name;
		if(!$this->isRegistered()){
			$this->timings = new TimingsHandler("** Command: " . $name);
			$this->label = $name;

			return true;
		}

		return false;
	}

	/**
	 * Registers the command into a Command map
	 *
	 * @return bool
	 */
	public function register(CommandMap $commandMap){
		if($this->allowChangesFrom($commandMap)){
			$this->commandMap = $commandMap;

			return true;
		}

		return false;
	}

	/**
	 * @return bool
	 */
	public function unregister(CommandMap $commandMap){
		if($this->allowChangesFrom($commandMap)){
			$this->commandMap = null;
			$this->activeAliases = $this->aliases;
			$this->label = $this->nextLabel;

			return true;
		}

		return false;
	}

	/**
	 * @return bool
	 */
	private function allowChangesFrom(CommandMap $commandMap){
		return $this->commandMap === null || $this->commandMap === $commandMap;
	}

	/**
	 * @return bool
	 */
	public function isRegistered(){
		return $this->commandMap !== null;
	}

	/**
	 * @return string[]
	 */
	public function getAliases(){
		return $this->activeAliases;
	}

	/**
	 * @return string
	 */
	public function getPermissionMessage(){
		return $this->permissionMessage;
	}

	/**
	 * @return string
	 */
	public function getDescription(){
		return $this->description;
	}

	/**
	 * @return string
	 */
	public function getUsage(){
		return $this->usageMessage;
	}

	/**
	 * @param string[] $aliases
	 */
	public function setAliases(array $aliases){
		$this->aliases = $aliases;
		if(!$this->isRegistered()){
			$this->activeAliases = (array) $aliases;
		}
	}

	public function getAliasesEnum() : CommandEnum{
		$enum = new CommandEnum("aliases", $this->aliases);
		return $enum;
	}

	/**
	 * @param string $description
	 */
	public function setDescription($description){
		if(strlen($description) > 0 && $description[0] == '%'){
			$description = Server::getInstance()->getLanguage()->translateString($description);
		}
		$this->description = $description;
	}

	/**
	 * @param string $permissionMessage
	 */
	public function setPermissionMessage($permissionMessage){
		if(strlen($permissionMessage) > 0 && $permissionMessage[0] == '%'){
			$permissionMessage = Server::getInstance()->getLanguage()->translateString($permissionMessage);
		}
		$this->permissionMessage = $permissionMessage;
	}

	/**
	 * @param string $usage
	 */
	public function setUsage($usage){
		if(strlen($usage) > 0 && $usage[0] == '%'){
			$usage = Server::getInstance()->getLanguage()->translateString($usage);
		}
		$this->usageMessage = $usage;
	}

	public static function getCommandSettings(Command $cmd){
		$defParam = new CommandParameter("args");
		$overload = new CommandOverload("default", [$defParam]);
		$cmd->addOverload($overload);
	}

	/**
	 * @param string $message
	 * @param bool   $sendToSource
	 */
	public static function broadcastCommandMessage(CommandSender $source, $message, $sendToSource = true){
		if($message instanceof TextContainer){
			$m = clone $message;
			$result = "[" . $source->getName() . ": " . ($source->getServer()->getLanguage()->get($m->getText()) !== $m->getText() ? "%" : "") . $m->getText() . "]";

			$users = $source->getServer()->getPluginManager()->getPermissionSubscriptions(Server::BROADCAST_CHANNEL_ADMINISTRATIVE);
			$colored = TextFormat::GRAY . TextFormat::ITALIC . $result;

			$m->setText($result);
			$result = clone $m;
			$m->setText($colored);
			$colored = clone $m;
		}else{
			$users = $source->getServer()->getPluginManager()->getPermissionSubscriptions(Server::BROADCAST_CHANNEL_ADMINISTRATIVE);
			$result = new TranslationContainer("chat.type.admin", [$source->getName(), $message]);
			$colored = new TranslationContainer(TextFormat::GRAY . TextFormat::ITALIC . "%chat.type.admin", [$source->getName(), $message]);
		}

		if($sendToSource === true && !($source instanceof ConsoleCommandSender)){
			$source->sendMessage($message);
		}

		foreach($users as $user){
			if($user instanceof CommandSender){
				if($user instanceof ConsoleCommandSender){
					$user->sendMessage($result);
				}elseif($user !== $source){
					$user->sendMessage($colored);
				}
			}
		}
	}

	public function __toString() : string{
		return $this->name;
	}
}
