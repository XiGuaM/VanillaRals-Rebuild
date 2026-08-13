<?php

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\command\CommandSender;
use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\event\TranslationContainer;
use pocketmine\item\Item;
use pocketmine\item\ItemBlock;
use pocketmine\math\Vector3;

use pocketmine\Player;
use pocketmine\utils\TextFormat;
use function count;
use function is_integer;
use function is_numeric;
use function round;
use function trim;

class SetBlockCommand extends VanillaCommand{

	public function __construct($name){
		parent::__construct(
			$name,
			"%pocketmine.command.setblock.description",
			"%pocketmine.command.setblock.usage"
		);
		$this->setPermission("pocketmine.command.setblock");
	}

	public function execute(CommandSender $sender, string $currentAlias, array $args){
		if(!$this->canExecute($sender)){
			return true;
		}

		if(count($args) < 4 || count($args) > 5){
			throw new InvalidCommandSyntaxException();
		}

		$itemblock = Item::fromString($args[3]);
		if($itemblock instanceof ItemBlock){
			$block = $itemblock->getBlock();
			if(isset($args[4]) && is_numeric($args[4])) $block->setDamage((int) $args[4]);

			$x = $args[0];
			$y = $args[1];
			$z = $args[2];

			if($x[0] === "~"){
				if((is_numeric(trim($x, "~")) || trim($x, "~") === "") && ($sender instanceof Player)) $x = (int) round(trim($x, "~") + $sender->x);
			}elseif(is_numeric($x)){
				$x = (int) round($x);
			}else{
				throw new InvalidCommandSyntaxException();
			}
			if($y[0] === "~"){
				if((is_numeric(trim($y, "~")) || trim($y, "~") === "") && ($sender instanceof Player)) $y = (int) round(trim($y, "~") + $sender->y);
				if($y < 0 || $y > 256) return false;
			}elseif(is_numeric($y)){
				$y = (int) round($y);
			}else{
				throw new InvalidCommandSyntaxException();
			}
			if($z[0] === "~"){
				if((is_numeric(trim($z, "~")) || trim($z, "~") === "") && ($sender instanceof Player)) $z = (int) round(trim($z, "~") + $sender->z);
			}elseif(is_numeric($z)){
				$z = (int) round($z);
			}else{
				throw new InvalidCommandSyntaxException();
			}
			if(!(is_integer($x) && is_integer($y) && is_integer($z))){
				throw new InvalidCommandSyntaxException();
			}

			$pos = new Vector3($x, $y, $z);
			if($pos instanceof Vector3){
				$level = ($sender instanceof Player) ? $sender->getLevel() : $sender->getServer()->getDefaultLevel();
				if($level->setBlock($pos, $block)){
					$sender->sendMessage("Successfully set the block at ($x, $y, $z) to block $args[3]");
					return true;
				}else{
					$sender->sendMessage(TextFormat::RED . new TranslationContainer("commands.generic.exception", []));
					return false;
				}
			}
		}else{
			$sender->sendMessage(TextFormat::RED . new TranslationContainer("command.setblock.invalidBlock", []));
			return false;
		}
		return true;
	}
}
