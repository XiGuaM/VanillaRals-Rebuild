<?php

declare(strict_types=1);

namespace pocketmine\command\utils;

use pocketmine\command\CommandSender;
use pocketmine\entity\Entity;
use pocketmine\level\Level;
use pocketmine\level\Position;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\Player;
use function abs;
use function array_merge;
use function array_reverse;
use function array_slice;
use function array_values;
use function count;
use function explode;
use function floor;
use function in_array;
use function is_numeric;
use function min;
use function preg_match;
use function shuffle;
use function str_starts_with;
use function strtolower;
use function substr;
use function usort;

class EntitySelector {
    
    private static array $args = [];
    
    public const ARG_X = "x";
    public const ARG_Y = "y";
    public const ARG_Z = "z";
    public const ARG_DX = "dx";
    public const ARG_DY = "dy";
    public const ARG_DZ = "dz";
    public const ARG_R = "r";
    public const ARG_RM = "rm";
    public const ARG_C = "c";
    public const ARG_L = "l";
    public const ARG_LM = "lm";
    public const ARG_M = "m";
    public const ARG_NAME = "name";
    public const ARG_RX = "rx";
    public const ARG_RXM = "rxm";
    public const ARG_RY = "ry";
    public const ARG_RYM = "rym";
    public const ARG_TYPE = "type";
    
    private static array $levelArgs;
    
    public static function init(): void {
        self::registerArgument(self::ARG_X);
        self::registerArgument(self::ARG_Y);
        self::registerArgument(self::ARG_Z);
        self::registerArgument(self::ARG_DX);
        self::registerArgument(self::ARG_DY);
        self::registerArgument(self::ARG_DZ);
        self::registerArgument(self::ARG_R);
        self::registerArgument(self::ARG_RM);
        self::registerArgument(self::ARG_C);
        self::registerArgument(self::ARG_L);
        self::registerArgument(self::ARG_LM);
        self::registerArgument(self::ARG_M);
        self::registerArgument(self::ARG_NAME);
        self::registerArgument(self::ARG_RX);
        self::registerArgument(self::ARG_RXM);
        self::registerArgument(self::ARG_RY);
        self::registerArgument(self::ARG_RYM);
        self::registerArgument(self::ARG_TYPE);
        
        self::$levelArgs = [self::ARG_X, self::ARG_Y, self::ARG_Z, self::ARG_DX, self::ARG_DY, self::ARG_DZ, self::ARG_RM, self::ARG_R];
    }
    
    private static function registerArgument(string $arg): void {
        self::$args[] = $arg;
    }
    
    /**
     * @return Entity[]
     */
    public static function matchEntities(CommandSender $sender, string $token): array {
        if (!preg_match('/^@([aeprs])(?:\[([^\]]*)\])?$/', $token, $matches)) {
            return [];
        }
        
        $selectorType = $matches[1];
        $argumentString = $matches[2] ?? "";
        $arguments = self::getArgumentMap($argumentString);
        
        if (!$arguments === null && !self::isEntityTypeValid($arguments)) {
            return [];
        }
        
        $vec = self::getVectorFromArguments($arguments, $sender);
        $levels = self::getLevels($sender, $arguments);
        $matchingEntities = [];
        
        foreach ($levels as $level) {
            if ($level === null) {
                continue;
            }
            
            $predicates = [];
            $predicates = array_merge($predicates, self::getTypePredicates($arguments, $selectorType));
            $predicates = array_merge($predicates, self::getXpLevelPredicates($arguments));
            $predicates = array_merge($predicates, self::getGamemodePredicates($arguments));
            $predicates = array_merge($predicates, self::getNamePredicates($arguments));
            $predicates = array_merge($predicates, self::getRadiusPredicates($arguments, $vec));
            $predicates = array_merge($predicates, self::getRotationsPredicates($arguments));
            
            if ($selectorType === "s") {
                if ($sender instanceof Entity) {
                    $entity = $sender;
                    
                    if (isset($arguments[self::ARG_DX]) || isset($arguments[self::ARG_DY]) || isset($arguments[self::ARG_DZ])) {
                        $dx = self::getInt($arguments, self::ARG_DX, 0);
                        $dy = self::getInt($arguments, self::ARG_DY, 0);
                        $dz = self::getInt($arguments, self::ARG_DZ, 0);
                        $aabb = self::getAABB($vec, $dx, $dy, $dz);
                        
                        if (!$aabb->intersectsWith($entity->getBoundingBox())) {
                            return [];
                        }
                    }
                    
                    foreach ($predicates as $predicate) {
                        if (!$predicate($entity)) {
                            return [];
                        }
                    }
                    
                    return [$entity];
                }
                return [];
            }
            
            $filtered = self::filterResults($arguments, $predicates, $selectorType, $level, $vec);
            $matchingEntities = array_merge($matchingEntities, $filtered);
        }
        
        return self::getEntitiesFromPredicates($matchingEntities, $arguments, $sender, $selectorType, $vec);
    }
    
    /**
     * @return Level[]
     */
    private static function getLevels(CommandSender $sender, array $arguments): array {
        $levels = [];
        
        if (self::hasLevelArgument($arguments) && $sender instanceof Position && $sender->getLevel() !== null) {
            $levels[] = $sender->getLevel();
        } else {
            $levels = array_values($sender->getServer()->getLevels());
        }
        
        return $levels;
    }
    
    private static function isEntityTypeValid(array $arguments): bool {
        $type = $arguments[self::ARG_TYPE] ?? null;
        
        if ($type !== null) {
            if (str_starts_with($type, "!")) {
                $type = substr($type, 1);
            }
            
            return is_numeric($type);
        }
        
        return true;
    }
    
    /**
     * @return callable[]
     */
    private static function getTypePredicates(array $arguments, string $selectorType): array {
        $type = $arguments[self::ARG_TYPE] ?? null;
        $predicates = [];
        
        if ($type !== null && in_array($selectorType, ["e", "r", "s"])) {
            $inverted = str_starts_with($type, "!");
            if ($inverted) {
                $type = substr($type, 1);
            }
            
            $entityId = is_numeric($type) ? (int) $type : -1;
            
            if ($entityId !== -1) {
                $predicates[] = function(Entity $entity = null) use ($entityId, $inverted): bool {
                    if ($entity === null) {
                        return false;
                    }
					return ($entity::NETWORK_ID === $entityId) !== $inverted;
                };
            }
        } elseif (!in_array($selectorType, ["e", "s"])) {
            $predicates[] = function(Entity $entity = null): bool {
                return $entity instanceof Player;
            };
        }
        
        return $predicates;
    }
    
    /**
     * @return callable[]
     */
    private static function getXpLevelPredicates(array $arguments): array {
        $lm = self::getInt($arguments, self::ARG_LM, -1);
        $l = self::getInt($arguments, self::ARG_L, -1);
        $predicates = [];
        
        if ($lm > -1 || $l > -1) {
            $predicates[] = function(Entity $entity = null) use ($lm, $l): bool {
                if ($entity instanceof Player) {
                    $level = $entity->getExperienceLevel();
                    return ($lm <= -1 || $level >= $lm) && ($l <= -1 || $level <= $l);
                }
                return false;
            };
        }
        
        return $predicates;
    }
    
    /**
     * @return callable[]
     */
    private static function getGamemodePredicates(array $arguments): array {
        $m = $arguments[self::ARG_M] ?? null;
        $predicates = [];
        
        if ($m !== null) {
            $inverted = str_starts_with($m, "!");
            if ($inverted) {
                $m = substr($m, 1);
            }
            
            $gamemodeId = is_numeric($m) ? (int) $m : self::parseGameMode($m);
            
            $predicates[] = function(Entity $entity = null) use ($inverted, $gamemodeId): bool {
                if ($entity instanceof Player) {
                    return $inverted ? $entity->getGamemode() !== $gamemodeId : $entity->getGamemode() === $gamemodeId;
                }
                return false;
            };
        }
        
        return $predicates;
    }
    
    /**
     * @return callable[]
     */
    private static function getNamePredicates(array $arguments): array {
        $name = $arguments[self::ARG_NAME] ?? null;
        $predicates = [];
        
        if ($name !== null) {
            $inverted = str_starts_with($name, "!");
            if ($inverted) {
                $name = substr($name, 1);
            }
            
            $predicates[] = function(Entity $entity = null) use ($name, $inverted): bool {
                if ($entity === null) {
                    return false;
                }
                return ($entity->getName() === $name) !== $inverted;
            };
        }
        
        return $predicates;
    }
    
    /**
     * @return callable[]
     */
    private static function getRadiusPredicates(array $arguments, Vector3 $vec): array {
        $rm = self::getInt($arguments, self::ARG_RM, -1);
        $r = self::getInt($arguments, self::ARG_R, -1);
        
        $rmInverted = $rm < -0.5;
        $rInverted = $r < -0.5;
        
        if ($rmInverted && $rInverted) {
            return [];
        }
        
        $rmSquare = pow(max($rm, 0.0001), 2);
        $rSquare = pow(max($r, 0.0001), 2);
        
        return [function(Entity $entity = null) use ($vec, $rmInverted, $rInverted, $rmSquare, $rSquare): bool {
            if ($entity === null) {
                return false;
            }
            $squaredDistance = $vec->distanceSquared($entity);
            return ($rmInverted || $squaredDistance >= $rmSquare) && ($rInverted || $squaredDistance <= $rSquare);
        }];
    }
    
    /**
     * @return callable[]
     */
    private static function getRotationsPredicates(array $arguments): array {
        $predicates = [];
        
        // Yaw
        if (isset($arguments[self::ARG_RYM]) || isset($arguments[self::ARG_RY])) {
            $rym = self::clampAngle(self::getInt($arguments, self::ARG_RYM, 0));
            $ry = self::clampAngle(self::getInt($arguments, self::ARG_RY, 359));
            
            $predicates[] = function(Entity $entity = null) use ($rym, $ry): bool {
                if ($entity === null) {
                    return false;
                }
                $yaw = self::clampAngle((int) floor($entity->getYaw()));
                if ($rym > $ry) {
                    return $yaw >= $rym || $yaw <= $ry;
                }
                return $yaw >= $rym && $yaw <= $ry;
            };
        }
        
        // Pitch
        if (isset($arguments[self::ARG_RXM]) || isset($arguments[self::ARG_RX])) {
            $rxm = self::clampAngle(self::getInt($arguments, self::ARG_RXM, 0));
            $rx = self::clampAngle(self::getInt($arguments, self::ARG_RX, 359));
            
            $predicates[] = function(Entity $entity = null) use ($rxm, $rx): bool {
                if ($entity === null) {
                    return false;
                }
                $pitch = self::clampAngle((int) floor($entity->getPitch()));
                if ($rxm > $rx) {
                    return $pitch >= $rxm || $pitch <= $rx;
                }
                return $pitch >= $rxm && $pitch <= $rx;
            };
        }
        
        return $predicates;
    }
    
    private static function clampAngle(int $angle): int {
        $angle = $angle % 360;
        if ($angle >= 180) {
            $angle -= 360;
        }
        if ($angle < -180) {
            $angle += 360;
        }
        return $angle;
    }
    
    /**
     * @param callable[] $predicates
     * @return Entity[]
     */
    private static function filterResults(array $arguments, array $predicates, string $selectorType, Level $level, Vector3 $vec): array {
        $type = $arguments[self::ARG_TYPE] ?? null;
        if ($type !== null && str_starts_with($type, "!")) {
            $type = substr($type, 1);
        }
        
        $playerOnly = $selectorType !== "e";
        $random = $selectorType === "r" && $type !== null;
        
        $dx = self::getInt($arguments, self::ARG_DX, 0);
        $dy = self::getInt($arguments, self::ARG_DY, 0);
        $dz = self::getInt($arguments, self::ARG_DZ, 0);
        $r = self::getInt($arguments, self::ARG_R, -1);
        
        $combinedPredicate = function(Entity $entity = null) use ($predicates): bool {
            if ($entity === null) {
                return false;
            }
            foreach ($predicates as $predicate) {
                if (!$predicate($entity)) {
                    return false;
                }
            }
            return true;
        };
        
        if (!isset($arguments[self::ARG_DX]) && !isset($arguments[self::ARG_DY]) && !isset($arguments[self::ARG_DZ])) {
            if ($r >= 0) {
                $aabb = new AxisAlignedBB(
                    $vec->x - $r, $vec->y - $r, $vec->z - $r,
                    $vec->x + $r + 1, $vec->y + $r + 1, $vec->z + $r + 1
                );
                
                if ($playerOnly && !$random) {
                    return self::getPlayers($level, $combinedPredicate);
                }
                return self::getNearbyEntities($level, $aabb, $combinedPredicate);
            } elseif ($selectorType === "a") {
                return self::getPlayers($level, $combinedPredicate);
            } elseif ($selectorType !== "p" && ($selectorType !== "r" || !$random)) {
                return self::getEntities($level, $combinedPredicate);
            } else {
                return self::getPlayers($level, $combinedPredicate);
            }
        } else {
            $aabb = self::getAABB($vec, $dx, $dy, $dz);
            
            if ($playerOnly && !$random) {
                $entities = self::getPlayers($level, function(Entity $entity) use ($aabb, $combinedPredicate): bool {
                    return $combinedPredicate($entity) && $aabb->intersectsWith($entity->getBoundingBox());
                });
                return array_values($entities);
            } else {
                $entities = self::getNearbyEntities($level, $aabb, $combinedPredicate);
                return array_values($entities);
            }
        }
    }
    
    /**
     * @param Entity[] $matchingEntities
     * @return Entity[]
     */
    private static function getEntitiesFromPredicates(array $matchingEntities, array $arguments, CommandSender $sender, string $selectorType, Vector3 $vec): array {
        $c = self::getInt($arguments, self::ARG_C, !in_array($selectorType, ["a", "e"]) ? 1 : 0);
        
        if (!in_array($selectorType, ["p", "a", "e"])) {
            if ($selectorType === "r") {
                shuffle($matchingEntities);
            }
        } else {
            usort($matchingEntities, function(Entity $a, Entity $b) use ($vec): int {
                $da = $vec->distanceSquared($a);
                $db = $vec->distanceSquared($b);
                if ($da === $db) return 0;
                return $da < $db ? -1 : 1;
            });
        }
        
        if ($c !== 0) {
            if ($c < 0) {
                $matchingEntities = array_reverse($matchingEntities);
                $c = abs($c);
            }
            $matchingEntities = array_slice($matchingEntities, 0, min($c, count($matchingEntities)));
        }
        
        return $matchingEntities;
    }
    
    private static function getAABB(Vector3 $vec, int $dx, int $dy, int $dz): AxisAlignedBB {
        $negativeX = $dx < 0;
        $negativeY = $dy < 0;
        $negativeZ = $dz < 0;
        
        $minX = $vec->x + ($negativeX ? $dx : 0);
        $minY = $vec->y + ($negativeY ? $dy : 0);
        $minZ = $vec->z + ($negativeZ ? $dz : 0);
        $maxX = $vec->x + ($negativeX ? 0 : $dx) + 1;
        $maxY = $vec->y + ($negativeY ? 0 : $dy) + 1;
        $maxZ = $vec->z + ($negativeZ ? 0 : $dz) + 1;
        
        return new AxisAlignedBB($minX, $minY, $minZ, $maxX, $maxY, $maxZ);
    }
    
    private static function getVectorFromArguments(array $arguments, CommandSender $sender): Vector3 {
        $defaultX = 0.0;
        $defaultY = 0.0;
        $defaultZ = 0.0;
        
        if ($sender instanceof Vector3) {
            $defaultX = $sender->x;
            $defaultY = $sender->y;
            $defaultZ = $sender->z;
        }
        
        return new Vector3(
            self::getCoordinate($arguments, self::ARG_X, $defaultX, true),
            self::getCoordinate($arguments, self::ARG_Y, $defaultY, false),
            self::getCoordinate($arguments, self::ARG_Z, $defaultZ, true)
        );
    }
    
    private static function getCoordinate(array $arguments, string $key, float $defaultCoordinate, bool $offset): float {
        if (isset($arguments[$key])) {
            $value = self::getIntValue($arguments[$key], (int) floor($defaultCoordinate));
            return $value + ($offset ? 0.5 : 0.0);
        }
        return $defaultCoordinate;
    }
    
    private static function hasLevelArgument(array $arguments): bool {
        foreach (self::$levelArgs as $arg) {
            if (isset($arguments[$arg])) {
                return true;
            }
        }
        return false;
    }
    
    private static function getInt(array $arguments, string $key, int $defaultValue): int {
        if (isset($arguments[$key])) {
            return self::getIntValue($arguments[$key], $defaultValue);
        }
        return $defaultValue;
    }
    
    private static function getIntValue(string $value, int $defaultValue): int {
        return is_numeric($value) ? (int) $value : $defaultValue;
    }
    
    private static function getArgumentMap(string $argumentString): array {
        $arguments = [];
        
        if ($argumentString !== "") {
            $parts = explode(",", $argumentString);
            foreach ($parts as $part) {
                $eqPos = strpos($part, "=");
                if ($eqPos !== false) {
                    $key = substr($part, 0, $eqPos);
                    $value = substr($part, $eqPos + 1);
                    if (in_array($key, self::$args)) {
                        $arguments[$key] = $value;
                    }
                }
            }
        }
        
        return $arguments;
    }
    
    /**
     * @return Entity[]
     */
    private static function getEntities(Level $level, callable $filter): array {
        $entities = [];
        foreach ($level->getEntities() as $entity) {
            if ($filter($entity)) {
                $entities[] = $entity;
            }
        }
        return $entities;
    }
    
    /**
     * @return Player[]
     */
    private static function getPlayers(Level $level, callable $filter): array {
        $players = [];
        foreach ($level->getPlayers() as $player) {
            if ($filter($player)) {
                $players[] = $player;
            }
        }
        return $players;
    }
    
    /**
     * @return Entity[]
     */
    private static function getNearbyEntities(Level $level, AxisAlignedBB $aabb, callable $filter): array {
        $entities = [];
        foreach ($level->getNearbyEntities($aabb) as $entity) {
            if ($filter($entity)) {
                $entities[] = $entity;
            }
        }
        return $entities;
    }
    
    private static function parseGameMode(string $name): int {
        $gamemodes = [
            "survival" => 0,
            "s" => 0,
            "creative" => 1,
            "c" => 1,
            "adventure" => 2,
            "a" => 2,
            "spectator" => 3,
            "sp" => 3
        ];
        
        return $gamemodes[strtolower($name)] ?? 0;
    }
    
    public static function canMatchesMultiplePlayers(string $inputSelector): bool {
        if (preg_match('/^@([aeprs])(?:\[([^\]]*)\])?$/', $inputSelector, $matches)) {
            $selectorType = $matches[1];
            $argumentString = $matches[2] ?? "";
            $arguments = self::getArgumentMap($argumentString);
            $c = self::getInt($arguments, self::ARG_C, !in_array($selectorType, ["a", "e"]) ? 1 : 0);
            return $c !== 1;
        }
        return false;
    }
    
    public static function hasArguments(string $inputSelector): bool {
        return (bool) preg_match('/^@[aeprs]\[.*\]$/', $inputSelector);
    }
}

EntitySelector::init();
