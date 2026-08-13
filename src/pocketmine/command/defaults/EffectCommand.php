<?php

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\command\CommandSender;
use pocketmine\command\overload\CommandEnum;
use pocketmine\command\overload\CommandOverload;
use pocketmine\command\overload\CommandParameter;
use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\entity\Effect;
use pocketmine\event\TranslationContainer;
use pocketmine\utils\TextFormat;
use function count;
use function strtolower;

class EffectCommand extends VanillaCommand{

	public function __construct($name){
		parent::__construct(
			$name,
			"%pocketmine.command.effect.description",
			"%command.effect.usage"
		);
		$this->setPermission("pocketmine.command.effect;pocketmine.command.effect.other");

		$this->addOverload(new CommandOverload("removeEffects", [
			new CommandParameter("player", CommandParameter::TYPE_TARGET, false),
			new CommandParameter("clear", CommandParameter::TYPE_ENUM, false, new CommandEnum(CommandEnum::TYPE_CUSTOM, ["clear"]))
		]));

		$this->addOverload(new CommandOverload("addEffect", [
			new CommandParameter("player", CommandParameter::TYPE_TARGET, false),
			new CommandParameter("effect", CommandParameter::TYPE_ENUM, false, new CommandEnum(CommandEnum::TYPE_EFFECT)),
			new CommandParameter("seconds", CommandParameter::TYPE_INT, true),
			new CommandParameter("amplifier", CommandParameter::TYPE_INT, true),
			new CommandParameter("hideParticles", CommandParameter::TYPE_BOOL, true)
		]));

		$this->addOverload(new CommandOverload("addEffectById", [
			new CommandParameter("player", CommandParameter::TYPE_TARGET, false),
			new CommandParameter("effect", CommandParameter::TYPE_INT, false),
			new CommandParameter("seconds", CommandParameter::TYPE_INT, true),
			new CommandParameter("amplifier", CommandParameter::TYPE_INT, true),
			new CommandParameter("hideParticles", CommandParameter::TYPE_BOOL, true)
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

		if($player === null){
			$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.player.notFound"));
			return true;
		}

		if($player->getName() != $sender->getName() && !$sender->hasPermission("pocketmine.command.effect.other")){
			$sender->sendMessage("You don't have permission to give effect to other player.");
			return true;
		}

		if(strtolower($args[1]) === "clear"){
			foreach($player->getEffects() as $effect){
				$player->removeEffect($effect->getId());
			}

			$sender->sendMessage(new TranslationContainer("commands.effect.success.removed.all", [$player->getDisplayName()]));
			return true;
		}

		$effect = Effect::getEffectByName($args[1]);

		if($effect === null){
			$effect = Effect::getEffect((int) $args[1]);
		}

		if($effect === null){
			$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.effect.notFound", [(string) $args[1]]));
			return true;
		}

		$amplification = 0;

		if(count($args) >= 3){
			$duration = ((int) $args[2]) * 20; //ticks
		}else{
			$duration = $effect->getDefaultDuration();
		}

		if(count($args) >= 4){
			$amplification = (int) $args[3];
			if($amplification > 255){
				$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.num.tooBig", [(string) $args[3], "255"]));
				return true;
			}elseif($amplification < 0){
				$sender->sendMessage(new TranslationContainer(TextFormat::RED . "%commands.generic.num.tooSmall", [(string) $args[3], "0"]));
				return true;
			}
		}

		if(count($args) >= 5){
			$v = strtolower($args[4]);
			if($v === "on" || $v === "true" || $v === "t" || $v === "1"){
				$effect->setVisible(false);
			}
		}

		if($duration === 0){
			if(!$player->hasEffect($effect->getId())){
				if(count($player->getEffects()) === 0){
					$sender->sendMessage(new TranslationContainer("commands.effect.failure.notActive.all", [$player->getDisplayName()]));
				}else{
					$sender->sendMessage(new TranslationContainer("commands.effect.failure.notActive", [$effect->getName(), $player->getDisplayName()]));
				}
				return true;
			}

			$player->removeEffect($effect->getId());
			$sender->sendMessage(new TranslationContainer("commands.effect.success.removed", [$effect->getName(), $player->getDisplayName()]));
		}else{
			$effect->setDuration($duration)->setAmplifier($amplification);

			$player->addEffect($effect);
			self::broadcastCommandMessage($sender, new TranslationContainer("%commands.effect.success", [$effect->getName(), $effect->getId(), $effect->getAmplifier(), $player->getDisplayName(), $effect->getDuration() / 20]));
		}

		return true;
	}
}
