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
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\utils\TextFormat;
use function count;
use function max;
use function min;

class CloneCommand extends VanillaCommand {
    
    private const MAX_BLOCKS = 16 * 16 * 256 * 8;
    
    public function __construct($name) {
        parent::__construct(
            $name,
            "%commands.clone.description",
            "/clone <begin: x y z> <end: x y z> <destination: x y z> [filtered|masked|replace] [force|move|normal] [tileId: int] [tileData: int]"
        );
        $this->setPermission("pocketmine.command.clone");
        
        $maskModeEnum = new CommandEnum(CommandEnum::TYPE_CUSTOM, ["replace", "masked"]);
        $cloneModeEnum = new CommandEnum(CommandEnum::TYPE_CUSTOM, ["normal", "force", "move"]);
        
        $this->addOverload(new CommandOverload("default", [
            new CommandParameter("begin", CommandParameter::TYPE_POSITION, false),
            new CommandParameter("end", CommandParameter::TYPE_POSITION, false),
            new CommandParameter("destination", CommandParameter::TYPE_POSITION, false),
            new CommandParameter("maskMode", CommandParameter::TYPE_ENUM, true, $maskModeEnum),
            new CommandParameter("cloneMode", CommandParameter::TYPE_ENUM, true, $cloneModeEnum)
        ]));
        
        $filteredEnum = new CommandEnum(CommandEnum::TYPE_CUSTOM, ["filtered"]);
        
        $this->addOverload(new CommandOverload("filtered", [
            new CommandParameter("begin", CommandParameter::TYPE_POSITION, false),
            new CommandParameter("end", CommandParameter::TYPE_POSITION, false),
            new CommandParameter("destination", CommandParameter::TYPE_POSITION, false),
            new CommandParameter("maskMode", CommandParameter::TYPE_ENUM, false, $filteredEnum),
            new CommandParameter("cloneMode", CommandParameter::TYPE_ENUM, false, $cloneModeEnum),
            new CommandParameter("tileId", CommandParameter::TYPE_INT, false),
            new CommandParameter("tileData", CommandParameter::TYPE_INT, false)
        ]));
    }
    
    public function execute(CommandSender $sender, string $currentAlias, array $args): bool {
        if (!$this->canExecute($sender)) {
            return true;
        }
        
        if (count($args) < 9) {
            throw new InvalidCommandSyntaxException();
        }
        
        $begin = $this->parseVector3($args[0], $args[1], $args[2], $sender)->floor();
        $end = $this->parseVector3($args[3], $args[4], $args[5], $sender)->floor();
        $destination = $this->parseVector3($args[6], $args[7], $args[8], $sender)->floor();
        
        $maskMode = "replace";
        $cloneMode = "normal";
        $tileId = 0;
        $tileData = 0;
        
        if (count($args) > 9) {
            $maskMode = $args[9];
            if (count($args) > 10) {
                $cloneMode = $args[10];
                if (count($args) > 11) {
                    $tileId = (int) $args[11];
                    if (count($args) > 12) {
                        $tileData = (int) $args[12];
                    }
                }
            }
        }
        
        $minX = (int) min($begin->x, $end->x);
        $minY = (int) min($begin->y, $end->y);
        $minZ = (int) min($begin->z, $end->z);
        $maxX = (int) max($begin->x, $end->x);
        $maxY = (int) max($begin->y, $end->y);
        $maxZ = (int) max($begin->z, $end->z);
        
        $sizeX = $maxX - $minX + 1;
        $sizeY = $maxY - $minY + 1;
        $sizeZ = $maxZ - $minZ + 1;
        $size = $sizeX * $sizeY * $sizeZ;
        
        if ($size > self::MAX_BLOCKS) {
            $sender->sendMessage(TextFormat::RED . "Too many blocks in the specified area ($size > " . self::MAX_BLOCKS . ")");
            return true;
        }
        
        $destMinX = (int) min($destination->x, $destination->x + $sizeX - 1);
        $destMinY = (int) min($destination->y, $destination->y + $sizeY - 1);
        $destMinZ = (int) min($destination->z, $destination->z + $sizeZ - 1);
        $destMaxX = (int) max($destination->x, $destination->x + $sizeX - 1);
        $destMaxY = (int) max($destination->y, $destination->y + $sizeY - 1);
        $destMaxZ = (int) max($destination->z, $destination->z + $sizeZ - 1);
        
        if ($minY < 0 || $maxY > 255 || $destMinY < 0 || $destMaxY > 255) {
            $sender->sendMessage(TextFormat::RED . "Cannot access blocks outside of the world");
            return true;
        }
        
        $sourceAABB = new AxisAlignedBB($minX, $minY, $minZ, $maxX, $maxY, $maxZ);
        $destAABB = new AxisAlignedBB($destMinX, $destMinY, $destMinZ, $destMaxX, $destMaxY, $destMaxZ);
        
        if ($sourceAABB->intersectsWith($destAABB) && $cloneMode !== "force") {
            $sender->sendMessage(TextFormat::RED . "Source and destination can not overlap");
            return true;
        }
        
        $level = $sender instanceof Player ? $sender->getLevel() : $sender->getServer()->getDefaultLevel();
        
        for ($chunkX = $minX >> 4; $chunkX <= $maxX >> 4; $chunkX++) {
            for ($chunkZ = $minZ >> 4; $chunkZ <= $maxZ >> 4; $chunkZ++) {
                if (!$level->isChunkLoaded($chunkX, $chunkZ)) {
                    $sender->sendMessage(TextFormat::RED . "Cannot access blocks outside of the world");
                    return true;
                }
            }
        }
        
        for ($chunkX = $destMinX >> 4; $chunkX <= $destMaxX >> 4; $chunkX++) {
            for ($chunkZ = $destMinZ >> 4; $chunkZ <= $destMaxZ >> 4; $chunkZ++) {
                if (!$level->isChunkLoaded($chunkX, $chunkZ)) {
                    $sender->sendMessage(TextFormat::RED . "Cannot access blocks outside of the world");
                    return true;
                }
            }
        }
        
        $sourceBlocks = [];
        for ($x = $minX; $x <= $maxX; $x++) {
            for ($z = $minZ; $z <= $maxZ; $z++) {
                for ($y = $minY; $y <= $maxY; $y++) {
                    $sourceBlocks[] = $level->getBlock(new Vector3($x, $y, $z));
                }
            }
        }
        
        $count = 0;
        $move = $cloneMode === "move";
        $index = 0;
        
        for ($x = $destMinX; $x <= $destMaxX; $x++) {
            for ($z = $destMinZ; $z <= $destMaxZ; $z++) {
                for ($y = $destMinY; $y <= $destMaxY; $y++) {
                    $sourceBlock = $sourceBlocks[$index++];
                    $destPos = new Vector3($x, $y, $z);
                    
                    $shouldClone = false;
                    
                    switch ($maskMode) {
                        case "replace":
                            $shouldClone = true;
                            break;
                        case "masked":
                            $shouldClone = $sourceBlock->getId() !== Block::AIR;
                            break;
                        case "filtered":
                            $shouldClone = $sourceBlock->getId() === $tileId && $sourceBlock->getDamage() === $tileData;
                            break;
                    }
                    
                    if ($shouldClone) {
                        $level->setBlock($destPos, Block::get($sourceBlock->getId(), $sourceBlock->getDamage()));
                        $count++;
                        
                        if ($move) {
                            $level->setBlock($sourceBlock, Block::get(Block::AIR));
                        }
                    }
                }
            }
        }
        
        if ($count === 0) {
            $sender->sendMessage(TextFormat::RED . "No blocks cloned");
        } else {
            $sender->sendMessage("$count blocks cloned");
        }
        
        return true;
    }
}