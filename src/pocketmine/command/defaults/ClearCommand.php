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
use pocketmine\Player;
use pocketmine\utils\TextFormat;
use function count;

class ClearCommand extends VanillaCommand {
    
    public function __construct($name) {
        parent::__construct(
            $name,
            "Clears items from player inventory.",
            "/clear [player: target] [itemId: int] [data: int] [maxCount: int]"
        );
        $this->setPermission("pocketmine.command.clear");
        
        $this->addOverload(new CommandOverload("default", [
            new CommandParameter("player", CommandParameter::TYPE_TARGET, true),
            new CommandParameter("itemId", CommandParameter::TYPE_INT, true),
            new CommandParameter("data", CommandParameter::TYPE_INT, true),
            new CommandParameter("maxCount", CommandParameter::TYPE_INT, true)
        ]));
    }
    
    public function execute(CommandSender $sender, string $currentAlias, array $args): bool {
        if (!$this->canExecute($sender)) {
            return true;
        }
        
        $player = null;
        $itemId = -1;
        $data = -1;
        $maxCount = -1;
        
        if (count($args) > 0) {
            $player = $sender->getServer()->getPlayer($args[0]);
            if ($player === null && $sender instanceof Player) {
                $player = $sender;
            }
            
            if (count($args) > 1) {
                $itemId = (int) $args[1];
                if (count($args) > 2) {
                    $data = (int) $args[2];
                    if (count($args) > 3) {
                        $maxCount = (int) $args[3];
                    }
                }
            }
        } elseif ($sender instanceof Player) {
            $player = $sender;
        } else {
            Command::broadcastCommandMessage($sender, new TranslationContainer("commands.generic.noTargetMatch", []));
            return true;
        }
        
        if ($player === null) {
            Command::broadcastCommandMessage($sender, new TranslationContainer("commands.generic.player.notFound", []));
            return true;
        }
        
        $inventory = $player->getInventory();
        
        if ($itemId === -1) {
            $count = 0;
            foreach ($inventory->getContents() as $slot) {
                if ($slot->getId() != 0) {
                    $count += $slot->getCount();
                }
            }
            $inventory->clearAll();
            
            $slot = $inventory->getItem(0);
            if ($slot->getId() != 0) {
                $count += $slot->getCount();
                $inventory->clear(0);
            }
            
            if ($count === 0) {
                Command::broadcastCommandMessage($sender, new TranslationContainer("commands.clear.failure.no.items", [$player->getName()]));
            } else {
                Command::broadcastCommandMessage($sender, new TranslationContainer("commands.clear.success", [$player->getName(), $count]));
            }
        } elseif ($maxCount === 0) {
            $item = Item::get($itemId, $data > -1 ? $data : 0);
            $count = 0;
            
            foreach ($inventory->getContents() as $slot) {
                if ($item->equals($slot, false, false)) {
                    $count += $slot->getCount();
                }
            }
            
            $slot = $inventory->getItem(0);
            if ($item->equals($slot, false, false)) {
                $count += $slot->getCount();
            }
            
            if ($count === 0) {
                Command::broadcastCommandMessage($sender, new TranslationContainer("commands.clear.failure.no.items", [$player->getName()]));
            } else {
                Command::broadcastCommandMessage($sender, new TranslationContainer("commands.clear.testing", [$count]));
            }
        } elseif ($maxCount === -1) {
            $item = Item::get($itemId, $data > -1 ? $data : 0);
            $count = 0;
            
            foreach ($inventory->getContents() as $index => $slot) {
                if ($item->equals($slot, false, false)) {
                    $count += $slot->getCount();
                    $inventory->clear($index);
                }
            }
            
            $slot = $inventory->getItem(0);
            if ($item->equals($slot, false, false)) {
                $count += $slot->getCount();
                $inventory->clear(0);
            }
            
            if ($count === 0) {
                Command::broadcastCommandMessage($sender, new TranslationContainer("commands.clear.failure.no.items", [$player->getName()]));
            } else {
                Command::broadcastCommandMessage($sender, new TranslationContainer("commands.clear.success", [$player->getName(), $count]));
            }
        } else {
            $item = Item::get($itemId, $data > -1 ? $data : 0);
            $remaining = $maxCount;
            
            foreach ($inventory->getContents() as $index => $slot) {
                if ($item->equals($slot, false, false)) {
                    $count = $slot->getCount();
                    $amount = min($count, $remaining);
                    
                    $slot->setCount($count - $amount);
                    $inventory->setItem($index, $slot);
                    
                    $remaining -= $amount;
                    if ($remaining <= 0) {
                        break;
                    }
                }
            }
            
            if ($remaining > 0) {
                $slot = $inventory->getItem(0);
                if ($item->equals($slot, false, false)) {
                    $count = $slot->getCount();
                    $amount = min($count, $remaining);
                    
                    $slot->setCount($count - $amount);
                    $inventory->setItem(0, $slot);
                }
            }
            
            if ($remaining === $maxCount) {
                Command::broadcastCommandMessage($sender, new TranslationContainer("commands.clear.failure.no.items", [$player->getName()]));
            } else {
                Command::broadcastCommandMessage($sender, new TranslationContainer("commands.clear.success", [$player->getName(), $maxCount - $remaining]));
            }
        }
        
        return true;
    }
}