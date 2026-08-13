<?php

declare(strict_types=1);

namespace pocketmine\command\utils;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\entity\Entity;
use pocketmine\level\Level;
use pocketmine\level\Position;
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\utils\TextFormat;
use function array_slice;
use function count;
use function explode;
use function is_numeric;
use function str_starts_with;
use function strtolower;
use function substr;

class CommandParser {

    private Command $command;
    private CommandSender $sender;
    private array $args;
    private int $cursor = -1;

    public function __construct(Command $command, CommandSender $sender, array $args) {
        $this->command = $command;
        $this->sender = $sender;
        $this->args = array_values($args);
    }

    private function next(): string {
        if (!isset($this->args[++$this->cursor])) {
            throw new \OutOfBoundsException("No more arguments");
        }
        return $this->args[$this->cursor];
    }

    public function getErrorMessage(): string {
        $parameter1 = "";
        try {
            $params = array_slice($this->args, 0, $this->cursor);
            if (count($params) > 0) {
                $parameter1 = " " . implode(" ", $params) . " ";
            }
        } catch (\Exception $e) {
            $parameter1 = "";
        }

        $parameter2 = "";
        try {
            $parameter2 = $this->args[$this->cursor];
        } catch (\Exception $e) {
            $parameter2 = "";
        }

        $parameter3 = "";
        try {
            $params = array_slice($this->args, $this->cursor + 1);
            if (count($params) > 0) {
                $parameter3 = " " . implode(" ", $params);
            }
        } catch (\Exception $e) {
            $parameter3 = "";
        }

        return TextFormat::RED . "Syntax error: Unexpected \"{$parameter2}\": at \"/{$this->command->getName()}{$parameter1}>>{$parameter2}<<{$parameter3}\"";
    }

    public function getTargetLevel(): Level {
        if ($this->sender instanceof Position && $this->sender->getLevel() !== null) {
            return $this->sender->getLevel();
        }
        return $this->sender->getServer()->getDefaultLevel();
    }

    public function parseInt(): int {
        $arg = $this->next();
        if (!is_numeric($arg)) {
            throw new InvalidCommandSyntaxException();
        }
        return (int) $arg;
    }

    public function parseDouble(): float {
        $arg = $this->next();
        if (!is_numeric($arg)) {
            throw new InvalidCommandSyntaxException();
        }
        return (float) $arg;
    }

    public function parseBoolean(): bool {
        $arg = strtolower($this->next());
        switch ($arg) {
            case "true":
                return true;
            case "false":
                return false;
            default:
                throw new InvalidCommandSyntaxException();
        }
    }

    public function parseString(): string {
        return $this->next();
    }

    /**
     * @template T of \UnitEnum
     * @param class-string<T> $enumType
     * @return T
     */
    public function parseEnum(string $enumType): \UnitEnum {
        $arg = strtoupper($this->next());
        
        if (!enum_exists($enumType)) {
            throw new InvalidCommandSyntaxException();
        }
        
        $cases = $enumType::cases();
        foreach ($cases as $case) {
            if ($case->name === $arg) {
                return $case;
            }
        }
        
        throw new InvalidCommandSyntaxException();
    }

    /**
     * @return Entity[]
     */
    public function parseTargets(): array {
        $arg = $this->next();
        return EntitySelector::matchEntities($this->sender, $arg);
    }

    /**
     * @return Player[]
     */
    public function parseTargetPlayers(): array {
        $targets = $this->parseTargets();
        $players = [];
        foreach ($targets as $entity) {
            if ($entity instanceof Player) {
                $players[] = $entity;
            }
        }
        return $players;
    }

    public function parsePosition(): Position {
        $vec3 = $this->parseVector3();
        return Position::fromObject($vec3, $this->getTargetLevel());
    }

    public function parseVector3(): Vector3 {
        $baseX = 0.0;
        $baseY = 0.0;
        $baseZ = 0.0;

        if ($this->sender instanceof Vector3) {
            $baseX = $this->sender->x;
            $baseY = $this->sender->y;
            $baseZ = $this->sender->z;
        }

        return new Vector3(
            $this->parseCoordinate($baseX),
            $this->parseCoordinate($baseY),
            $this->parseCoordinate($baseZ)
        );
    }

    /**
     * @return array{x: float, z: float}
     */
    public function parseVector2(): array {
        $baseX = 0.0;
        $baseZ = 0.0;

        if ($this->sender instanceof Vector3) {
            $baseX = $this->sender->x;
            $baseZ = $this->sender->z;
        }

        return [
            'x' => $this->parseCoordinate($baseX),
            'z' => $this->parseCoordinate($baseZ)
        ];
    }

    private function parseCoordinate(float $baseCoordinate): float {
        $arg = $this->next();
        
        if (str_starts_with($arg, "~")) {
            $relativeCoordinate = substr($arg, 1);
            if ($relativeCoordinate === "") {
                return $baseCoordinate;
            }
            if (!is_numeric($relativeCoordinate)) {
                throw new InvalidCommandSyntaxException();
            }
            return $baseCoordinate + (float) $relativeCoordinate;
        }
        
        if (!is_numeric($arg)) {
            throw new InvalidCommandSyntaxException();
        }
        return (float) $arg;
    }
}
