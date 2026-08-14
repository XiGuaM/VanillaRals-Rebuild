<?php

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\command\CommandSender;
use pocketmine\command\overload\CommandEnum;
use pocketmine\command\overload\CommandParameter;
use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\level\generator\structure\StructureLocator;
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\utils\TextFormat;
use function implode;
use function strtolower;

class LocateCommand extends VanillaCommand{
	public function __construct($name){
		parent::__construct($name, "Locates the nearest generated structure", "/locate <structure>");
		$this->setPermission("pocketmine.command.locate");
		$this->getOverload("default")->setParameter(0, new CommandParameter("structure", CommandParameter::TYPE_ENUM, false, new CommandEnum(CommandEnum::TYPE_CUSTOM, ["village", "stronghold", "mineshaft", "temple", "desert_temple", "jungle_temple", "swamp_hut", "mansion", "fortress"])));
	}

	public function execute(CommandSender $sender, string $currentAlias, array $args){
		if(!$this->canExecute($sender)) return true;
		if(count($args) !== 1) throw new InvalidCommandSyntaxException();
		$level = $sender instanceof Player ? $sender->getLevel() : $sender->getServer()->getDefaultLevel();
		$origin = $sender instanceof Player ? $sender->asVector3() : $level->getSpawnLocation();
		$type = strtolower($args[0]);
		if(!in_array($type, StructureLocator::supported($level), true) && !($type === "nether_fortress" || $type === "desert_pyramid")){
			$sender->sendMessage(TextFormat::RED . "This world supports: " . implode(", ", StructureLocator::supported($level)));
			return true;
		}
		$position = StructureLocator::locate($level, $type, $origin);
		if(!($position instanceof Vector3)){
			$sender->sendMessage(TextFormat::RED . "Unable to find that structure in the search range");
			return true;
		}
		$sender->sendMessage("The nearest " . $type . " is at " . (int) $position->x . ", " . (int) $position->y . ", " . (int) $position->z);
		return true;
	}
}
