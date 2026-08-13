<?php

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\block\Block;
use pocketmine\command\CommandSender;
use pocketmine\command\overload\CommandEnum;
use pocketmine\command\overload\CommandOverload;
use pocketmine\command\overload\CommandParameter;
use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\command\Command;
use pocketmine\event\TranslationContainer;
use pocketmine\level\Level;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\utils\TextFormat;
use function count;
use function floor;
use function max;
use function min;

class FillCommand extends VanillaCommand {
    
    private const MAX_BLOCKS = 16 * 16 * 16 * 8;
    
    public function __construct($name) {
        parent::__construct(
            $name,
            "%commands.fill.description",
            "/fill <from: x y z> <to: x y z> <tileId: int> [tileData: int] [outline|hollow|destroy|keep|replace [replaceTileId: int] [replaceDataValue: int]]"
        );
        $this->setPermission("pocketmine.command.fill");
        
        $fillModeEnum = new CommandEnum(CommandEnum::TYPE_CUSTOM, ["outline", "hollow", "destroy", "keep", "replace"]);
        
        $this->addOverload(new CommandOverload("default", [
            new CommandParameter("from", CommandParameter::TYPE_POSITION, false),
            new CommandParameter("to", CommandParameter::TYPE_POSITION, false),
            new CommandParameter("tileId", CommandParameter::TYPE_INT, false),
            new CommandParameter("tileData", CommandParameter::TYPE_INT, true),
            new CommandParameter("oldBlockHandling", CommandParameter::TYPE_ENUM, true, $fillModeEnum)
        ]));
        
        $replaceEnum = new CommandEnum(CommandEnum::TYPE_CUSTOM, ["replace"]);
        
        $this->addOverload(new CommandOverload("replace", [
            new CommandParameter("from", CommandParameter::TYPE_POSITION, false),
            new CommandParameter("to", CommandParameter::TYPE_POSITION, false),
            new CommandParameter("tileId", CommandParameter::TYPE_INT, false),
            new CommandParameter("tileData", CommandParameter::TYPE_INT, false),
            new CommandParameter("oldBlockHandling", CommandParameter::TYPE_ENUM, false, $replaceEnum),
            new CommandParameter("replaceTileId", CommandParameter::TYPE_INT, true),
            new CommandParameter("replaceDataValue", CommandParameter::TYPE_INT, true)
        ]));
    }
    
    public function execute(CommandSender $sender, string $currentAlias, array $args): bool {
        if (!$this->canExecute($sender)) {
            return true;
        }
        
        if (count($args) < 7) {
            throw new InvalidCommandSyntaxException();
        }
        
        $from = $this->parseVector3($args[0], $args[1], $args[2], $sender)->floor();
        $to = $this->parseVector3($args[3], $args[4], $args[5], $sender)->floor();
        $tileId = (int) $args[6];
        $tileData = 0;
        $oldBlockHandling = "replace";
        $replaceTileId = 0;
        $replaceDataValue = 0;
        
        if (count($args) > 7) {
            $tileData = (int) $args[7];
            if (count($args) > 8) {
                $oldBlockHandling = $args[8];
                if (count($args) > 9) {
                    $replaceTileId = (int) $args[9];
                    if (count($args) > 10) {
                        $replaceDataValue = (int) $args[10];
                    }
                }
            }
        }
        
        $minX = (int) min($from->x, $to->x);
        $minY = (int) min($from->y, $to->y);
        $minZ = (int) min($from->z, $to->z);
        $maxX = (int) max($from->x, $to->x);
        $maxY = (int) max($from->y, $to->y);
        $maxZ = (int) max($from->z, $to->z);
        
        if ($minY < 0 || $maxY > 255) {
            Command::broadcastCommandMessage($sender, new TranslationContainer("commands.fill.outOfWorld", []));
            return true;
        }
        
        $size = ($maxX - $minX + 1) * ($maxY - $minY + 1) * ($maxZ - $minZ + 1);
        if ($size > self::MAX_BLOCKS) {
            Command::broadcastCommandMessage($sender, new TranslationContainer("commands.fill.tooManyBlocks", [$size, self::MAX_BLOCKS]));
            return true;
        }
        
        $level = $sender instanceof Player ? $sender->getLevel() : $sender->getServer()->getDefaultLevel();
        
        for ($chunkX = $minX >> 4; $chunkX <= $maxX >> 4; $chunkX++) {
            for ($chunkZ = $minZ >> 4; $chunkZ <= $maxZ >> 4; $chunkZ++) {
                if (!$level->isChunkLoaded($chunkX, $chunkZ)) {
                    Command::broadcastCommandMessage($sender, new TranslationContainer("commands.fill.outOfWorld", []));
                    return true;
                }
            }
        }
        
        $block = Block::get($tileId, $tileData);
        $count = 0;
        
        switch ($oldBlockHandling) {
            case "outline":
                for ($x = $minX; $x <= $maxX; $x++) {
                    for ($z = $minZ; $z <= $maxZ; $z++) {
                        for ($y = $minY; $y <= $maxY; $y++) {
                            if ($x === $minX || $x === $maxX || $z === $minZ || $z === $maxZ || $y === $minY || $y === $maxY) {
                                $level->setBlock(new Vector3($x, $y, $z), $block);
                                $count++;
                            }
                        }
                    }
                }
                break;
                
            case "hollow":
                for ($x = $minX; $x <= $maxX; $x++) {
                    for ($z = $minZ; $z <= $maxZ; $z++) {
                        for ($y = $minY; $y <= $maxY; $y++) {
                            if ($x === $minX || $x === $maxX || $z === $minZ || $z === $maxZ || $y === $minY || $y === $maxY) {
                                $level->setBlock(new Vector3($x, $y, $z), $block);
                            } else {
                                $level->setBlock(new Vector3($x, $y, $z), Block::get(Block::AIR));
                            }
                            $count++;
                        }
                    }
                }
                break;
                
            case "destroy":
                $aabb = new AxisAlignedBB($minX, $minY, $minZ, $maxX, $maxY, $maxZ);
                $blocks = self::getLevelBlocks($level, $aabb);
                foreach ($blocks as $oldBlock) {
                    $level->useBreakOn($oldBlock);
                    $level->setBlock($oldBlock, $block);
                    $count++;
                }
                break;
                
            case "keep":
                for ($x = $minX; $x <= $maxX; $x++) {
                    for ($z = $minZ; $z <= $maxZ; $z++) {
                        for ($y = $minY; $y <= $maxY; $y++) {
                            $currentBlock = $level->getBlock(new Vector3($x, $y, $z));
                            if ($currentBlock->getId() === Block::AIR) {
                                $level->setBlock(new Vector3($x, $y, $z), $block);
                                $count++;
                            }
                        }
                    }
                }
                break;
                
            case "replace":
            default:
                for ($x = $minX; $x <= $maxX; $x++) {
                    for ($z = $minZ; $z <= $maxZ; $z++) {
                        for ($y = $minY; $y <= $maxY; $y++) {
                            $currentBlock = $level->getBlock(new Vector3($x, $y, $z));
                            if ($currentBlock->getId() === $replaceTileId && ($replaceDataValue === 0 || $currentBlock->getDamage() === $replaceDataValue)) {
                                $level->setBlock(new Vector3($x, $y, $z), $block);
                                $count++;
                            }
                        }
                    }
                }
                break;
        }
        
        if ($count === 0) {
            Command::broadcastCommandMessage($sender, new TranslationContainer("commands.fill.failed", []));
        } else {
            Command::broadcastCommandMessage($sender, new TranslationContainer("commands.fill.success", [$count]));
        }
        
        return true;
    }
}