<?php

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\command\overload\CommandEnum;
use pocketmine\command\overload\CommandOverload;
use pocketmine\command\overload\CommandParameter;
use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\event\TranslationContainer;
use pocketmine\item\Item;
use pocketmine\nbt\JsonNBTParser;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\Player;
use pocketmine\utils\TextFormat;
use function array_slice;
use function count;
use function implode;

class GiveCommand extends VanillaCommand{

	public function __construct($name){
		parent::__construct(
			$name,
			"%pocketmine.command.give.description",
			"%pocketmine.command.give.usage"
		);
		$this->setPermission("pocketmine.command.give");

		$this->addOverload(new CommandOverload("byName", [
			new CommandParameter("player", CommandParameter::TYPE_TARGET, false),
			new CommandParameter("itemName", CommandParameter::TYPE_ENUM, false, new CommandEnum(CommandEnum::TYPE_ITEM)),
			new CommandParameter("amount", CommandParameter::TYPE_INT, true),
			new CommandParameter("data", CommandParameter::TYPE_INT, true),
			new CommandParameter("components", CommandParameter::TYPE_COMPONENTS, true)
		]));

		$this->addOverload(new CommandOverload("byId", [
			new CommandParameter("player", CommandParameter::TYPE_TARGET, false),
			new CommandParameter("itemId", CommandParameter::TYPE_INT, false),
			new CommandParameter("amount", CommandParameter::TYPE_INT, true),
			new CommandParameter("data", CommandParameter::TYPE_INT, true),
			new CommandParameter("components", CommandParameter::TYPE_COMPONENTS, true)
		]));
	}

	public function execute(CommandSender $sender, string $currentAlias, array $args){
		if(!$this->canExecute($sender)){
			return true;
		}

		if(count($args) < 2){
			throw new InvalidCommandSyntaxException();
		}

		$player = $sender->getServer()->getPlayer($args[0]);
		$item = Item::fromString($args[1]);

		if(!isset($args[2])){
			$item->setCount($item->getMaxStackSize());
		}else{
			$item->setCount((int) $args[2]);
		}

		if(isset($args[3])){
			$item->setDamage($args[3]);
		}

		if(isset($args[4])){
			$tags = $exception = null;
			$data = implode(" ", array_slice($args, 4));
			try{
				$tags = JsonNBTParser::parseJSON($data);
			}catch(\Throwable $ex){
				$exception = $ex;
			}

			if(!($tags instanceof CompoundTag) || $exception !== null){
				$sender->sendMessage(new TranslationContainer("commands.give.tagError", [$exception !== null ? $exception->getMessage() : "Invalid tag conversion"]));
				return true;
			}

			$item->setNamedTag($tags);
		}

		if($player instanceof Player){
			if($item->getId() === 0){
				$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.give.item.notFound", [$args[1]]));

				return true;
			}

			//TODO: overflow
			$player->getInventory()->addItem(clone $item);
		}else{
			$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.player.notFound"));

			return true;
		}

		Command::broadcastCommandMessage($sender, new TranslationContainer("%commands.give.success", [
			$item->getName() . " (" . $item->getId() . ":" . $item->getDamage() . ")",
			(string) $item->getCount(),
			$player->getName()
		]));
		return true;
	}
}
