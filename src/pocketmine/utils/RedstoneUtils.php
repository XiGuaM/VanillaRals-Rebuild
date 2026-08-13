<?php

declare(strict_types=1);

namespace pocketmine\utils;

use pocketmine\block\Block;
use pocketmine\block\IRedstone;
use pocketmine\level\Level;
use function microtime;
use function spl_object_id;

class RedstoneUtils {
	private static array $updateQueues = [];
	private static array $updateQueueIndexes = [];
	public static function update(Block $block) : void{
		if(!($block instanceof IRedstone) || $block->getLevel() === null) return;
		$level = $block->getLevel();
		$levelId = spl_object_id($level);
		$blockId = ((int) $block->x) . ":" . ((int) $block->y) . ":" . ((int) $block->z);
		if(isset(self::$updateQueueIndexes[$levelId][$blockId])) return;
		self::$updateQueues[$levelId][] = [(int) $block->x, (int) $block->y, (int) $block->z];
		self::$updateQueueIndexes[$levelId][$blockId] = true;
	}

	public static function process(Level $level, int $limit = 2048, float $timeLimitMs = 4.0) : int{
		$levelId = spl_object_id($level);
		$started = microtime(true);
		$processed = 0;
		while(!empty(self::$updateQueues[$levelId]) && $processed < $limit){
			$queue = self::$updateQueues[$levelId];
			unset(self::$updateQueues[$levelId], self::$updateQueueIndexes[$levelId]);
			$count = count($queue);
			for($i = 0; $i < $count && $processed < $limit; ++$i){
				[$x, $y, $z] = $queue[$i];
				$current = $level->getBlockAt($x, $y, $z);
				if($current instanceof IRedstone) $current->onRedstoneUpdate();
				++$processed;
				if($processed >= 512 && ($processed & 15) === 0 && (microtime(true) - $started) * 1000 >= $timeLimitMs){
					++$i;
					break;
				}
			}
			if($i < $count) self::prependPending($levelId, $queue, $i);
			if($i < $count || (microtime(true) - $started) * 1000 >= $timeLimitMs) break;
		}
		return $processed;
	}

	private static function prependPending(int $levelId, array $queue, int $offset) : void{
		$pending = [];
		$index = [];
		foreach(array_slice($queue, $offset) as $position){
			$id = $position[0] . ":" . $position[1] . ":" . $position[2];
			if(isset($index[$id])) continue;
			$pending[] = $position;
			$index[$id] = true;
		}
		foreach(self::$updateQueues[$levelId] ?? [] as $position){
			$id = $position[0] . ":" . $position[1] . ":" . $position[2];
			if(isset($index[$id])) continue;
			$pending[] = $position;
			$index[$id] = true;
		}
		self::$updateQueues[$levelId] = $pending;
		self::$updateQueueIndexes[$levelId] = $index;
	}

	public static function getPendingCount(Level $level) : int{
		return count(self::$updateQueues[spl_object_id($level)] ?? []);
	}

	public static function isNormalBlock(Block $block) : bool {
		return !$block->isTransparent() && $block->isSolid() && !RedstoneUtils::isPowerSource($block);
	}

	public static function getStrongPower(Block $block, int $face) : int {
		if ($block instanceof IRedstone){
			return $block->getStrongPower($face);
		} else {
			return 0;
		}
	}

	public static function getWeakPower(Block $block, int $face) : int {
		if ($block instanceof IRedstone) {
			return $block->getWeakPower($face);
		} else {
			return 0;
		}
	}

	public static function isPowerSource(Block $block) : bool {
		if ($block instanceof IRedstone) {
			return $block->isPowerSource();
		}
		return false;
	}
}
