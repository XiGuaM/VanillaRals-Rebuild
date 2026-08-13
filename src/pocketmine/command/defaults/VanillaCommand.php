<?php

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\Player;
use pocketmine\math\Vector3;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use function substr;

abstract class VanillaCommand extends Command {
	const MAX_COORD = 30000000;
	const MIN_COORD = -30000000;

	/**
	 * VanillaCommand constructor.
	 *
	 * @param string $name
	 * @param string $description
	 * @param null   $usageMessage
	 */
	public function __construct($name, $description = "", $usageMessage = null, array $aliases = []){
		parent::__construct($name, $description, $usageMessage, $aliases);
	}

	/**
	 * @param int $min
	 * @param int $max
	 *
	 * @return int
	 */
	protected function getInteger(CommandSender $sender, $value, $min = self::MIN_COORD, $max = self::MAX_COORD){
		$i = (int) $value;

		if($i < $min){
			$i = $min;
		}elseif($i > $max){
			$i = $max;
		}

		return $i;
	}

	/**
	 * @param int $min
	 * @param int $max
	 *
	 * @return float|int
	 */
	protected function getRelativeDouble($original, CommandSender $sender, $input, $min = self::MIN_COORD, $max = self::MAX_COORD){
		if($input[0] === "~"){
			$value = $this->getDouble($sender, substr($input, 1));

			return $original + $value;
		}

		return $this->getDouble($sender, $input, $min, $max);
	}

	/**
	 * @param int $min
	 * @param int $max
	 *
	 * @return float|int
	 */
	protected function getDouble(CommandSender $sender, $value, $min = self::MIN_COORD, $max = self::MAX_COORD){
		$i = (double) $value;

		if($i < $min){
			$i = $min;
		}elseif($i > $max){
			$i = $max;
		}

		return $i;
	}
	
	protected static function getLevelBlocks(Level $level, AxisAlignedBB $bb): array {
        $minX = (int) floor(min($bb->minX, $bb->maxX));
        $minY = (int) floor(min($bb->minY, $bb->maxY));
        $minZ = (int) floor(min($bb->minZ, $bb->maxZ));
        $maxX = (int) floor(max($bb->minX, $bb->maxX));
        $maxY = (int) floor(max($bb->minY, $bb->maxY));
        $maxZ = (int) floor(max($bb->minZ, $bb->maxZ));
        
        $blocks = [];
        for ($z = $minZ; $z <= $maxZ; ++$z) {
            for ($x = $minX; $x <= $maxX; ++$x) {
                for ($y = $minY; $y <= $maxY; ++$y) {
                    $blocks[] = $level->getBlock(new Vector3($x, $y, $z));
                }
            }
        }
        
        return $blocks;
    }
    
    protected function getTargetPlayer(CommandSender $sender, string $name = ""): ?Player {
        if ($name === "") {
            if ($sender instanceof Player) {
                return $sender;
            }
            return null;
        }
        return $sender->getServer()->getPlayer($name);
    }
    
    protected function parseVector3(string $x, string $y, string $z, CommandSender $sender): Vector3 {
        $pos = new Vector3((float) $x, (float) $y, (float) $z);
        
        if ($sender instanceof Player) {
            if ($x[0] === "~") $pos->x = $sender->x + (float)(substr($x, 1) ?? 0);
            if ($y[0] === "~") $pos->y = $sender->y + (float)(substr($y, 1) ?? 0);
            if ($z[0] === "~") $pos->z = $sender->z + (float)(substr($z, 1) ?? 0);
        }
        
        return $pos;
    }
}
