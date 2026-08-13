<?php

declare(strict_types=1);

namespace pocketmine\entity\ai;

use pocketmine\block\Block;
use pocketmine\entity\Mob;
use pocketmine\math\Vector3;
use pocketmine\Server;
use SplPriorityQueue;
use function abs;
use function atan2;
use function array_key_exists;
use function array_reverse;
use function array_shift;
use function array_slice;
use function count;
use function floor;
use function cos;
use function max;
use function min;
use function sqrt;
use function sin;

final class GroundPathNavigator{
	private static $budgetTick = -1;
	private static $searchesThisTick = 0;
	private static $cacheBucket = -1;
	private static $pathCache = [];

	private $mob;
	private $path = [];
	private $goalX = 0.0;
	private $goalY = 0.0;
	private $goalZ = 0.0;
	private $repathAt = 0;
	private $failureUntil = 0;
	private $failureCount = 0;
	private $lastDistance = null;
	private $stuckTicks = 0;
	private $directPathKey = "";
	private $directPathUntil = 0;
	private $directPathResult = false;
	private $crowdUntil = 0;
	private $crowd = 0;

	public function __construct(Mob $mob){
		$this->mob = $mob;
	}

	public function reset() : void{
		$this->path = [];
		$this->repathAt = 0;
		$this->failureUntil = 0;
		$this->failureCount = 0;
		$this->lastDistance = null;
		$this->stuckTicks = 0;
	}

	public function isPersistentlyBlocked() : bool{
		return empty($this->path) && $this->failureCount >= 2;
	}

	public function nextPoint(Vector3 $goal, int $tick) : Vector3{
		$movedGoal = abs($goal->x - $this->goalX) + abs($goal->y - $this->goalY) + abs($goal->z - $this->goalZ) > 2.5;
		if($movedGoal){
			$this->path = [];
			$this->failureCount = 0;
			$this->failureUntil = 0;
		}

		$this->goalX = $goal->x;
		$this->goalY = $goal->y;
		$this->goalZ = $goal->z;
		$this->consumeReachedNodes();

		if(!empty($this->path)){
			$this->updateProgress();
			if($this->stuckTicks < 24 && $this->canReachNode($this->path[0])){
				return $this->path[0];
			}
			$this->path = [];
			$this->repathAt = $tick;
		}

		if($this->hasDirectPath($goal, $tick)){
			$this->failureCount = 0;
			return $goal;
		}

		if($tick >= $this->repathAt && $tick >= $this->failureUntil && self::acquireSearchSlot($tick, $this->crowdCount())){
			$this->path = $this->findPath($goal);
			$this->repathAt = $tick + 18 + ($this->mob->getId() % 13);
			$this->lastDistance = null;
			$this->stuckTicks = 0;
			if(empty($this->path)){
				$this->failureCount = min(6, $this->failureCount + 1);
				$this->failureUntil = $tick + 8 + $this->failureCount * 10 + ($this->mob->getId() % 7);
			}else{
				$this->failureCount = 0;
			}
		}

		$this->consumeReachedNodes();
		return !empty($this->path) ? $this->path[0] : new Vector3($this->mob->x, $this->mob->y, $this->mob->z);
	}

	public function hasLineOfSight(Vector3 $target) : bool{
		$from = new Vector3($this->mob->x, $this->mob->y + $this->mob->getEyeHeight(), $this->mob->z);
		$to = new Vector3($target->x, $target->y + ($target instanceof Mob ? $target->getEyeHeight() : 0.8), $target->z);
		$dx = $to->x - $from->x;
		$dy = $to->y - $from->y;
		$dz = $to->z - $from->z;
		$steps = max(1, (int) (sqrt($dx * $dx + $dy * $dy + $dz * $dz) * 3));
		$lastX = PHP_INT_MIN;
		$lastY = PHP_INT_MIN;
		$lastZ = PHP_INT_MIN;
		for($i = 1; $i < $steps; ++$i){
			$ratio = $i / $steps;
			$x = (int) floor($from->x + $dx * $ratio);
			$y = (int) floor($from->y + $dy * $ratio);
			$z = (int) floor($from->z + $dz * $ratio);
			if($x === $lastX && $y === $lastY && $z === $lastZ) continue;
			$lastX = $x;
			$lastY = $y;
			$lastZ = $z;
			$block = $this->mob->getLevel()->getBlockAt($x, $y, $z);
			if($block->getBoundingBox() !== null && $block->isSolid()) return false;
		}
		return true;
	}

	public function findEscapePoint(Vector3 $danger) : Vector3{
		$angle = atan2($this->mob->z - $danger->z, $this->mob->x - $danger->x);
		$fallback = null;
		foreach([8, 6, 4, 2] as $distance){
			foreach([0.0, 0.65, -0.65, 1.25, -1.25, 2.1, -2.1] as $offset){
				$x = (int) floor($this->mob->x + cos($angle + $offset) * $distance);
				$z = (int) floor($this->mob->z + sin($angle + $offset) * $distance);
				$y = $this->findWalkableY($x, (int) floor($this->mob->y), $z);
				if($y === null) continue;
				$candidate = new Vector3($x + 0.5, $y, $z + 0.5);
				if($fallback === null) $fallback = $candidate;
				if($this->calculateDirectPath($candidate)) return $candidate;
			}
		}
		return $fallback instanceof Vector3 ? $fallback : new Vector3($this->mob->x, $this->mob->y, $this->mob->z);
	}

	private static function acquireSearchSlot(int $tick, int $crowd) : bool{
		if(self::$budgetTick !== $tick){
			self::$budgetTick = $tick;
			self::$searchesThisTick = 0;
		}
		$limit = $crowd > 28 ? 2 : 4;
		if(self::$searchesThisTick >= $limit) return false;
		++self::$searchesThisTick;
		return true;
	}

	private function crowdCount() : int{
		$tick = Server::getInstance()->getTick();
		if($tick >= $this->crowdUntil){
			$this->crowd = count($this->mob->getLevel()->getNearbyEntities($this->mob->getBoundingBox()->grow(10, 5, 10), $this->mob));
			$this->crowdUntil = $tick + 20 + ($this->mob->getId() % 7);
		}
		return $this->crowd;
	}

	private function findPath(Vector3 $goal) : array{
		$startX = (int) floor($this->mob->x);
		$startZ = (int) floor($this->mob->z);
		$startY = $this->findWalkableY($startX, (int) floor($this->mob->y), $startZ);
		$goalX = (int) floor($goal->x);
		$goalZ = (int) floor($goal->z);
		$goalY = $this->findWalkableY($goalX, (int) floor($goal->y), $goalZ);
		if($startY === null || $goalY === null) return [];

		$crowd = $this->crowdCount();
		$range = $crowd > 28 ? 10 : ($crowd > 14 ? 14 : 20);
		$maxNodes = $crowd > 28 ? 80 : ($crowd > 14 ? 120 : 220);
		$cacheKey = $this->cacheKey($startX, $startY, $startZ, $goalX, $goalY, $goalZ, $range);
		$cached = self::cachedPath($cacheKey);
		if($cached !== null) return $cached;

		$open = new SplPriorityQueue();
		$open->setExtractFlags(SplPriorityQueue::EXTR_DATA);
		$startKey = self::nodeKey($startX, $startY, $startZ);
		$nodes = [$startKey => [$startX, $startY, $startZ, 0, null]];
		$closed = [];
		$open->insert($startKey, -$this->heuristic($startX, $startY, $startZ, $goalX, $goalY, $goalZ));
		$bestKey = $startKey;
		$bestDistance = PHP_INT_MAX;
		$walkableCache = [];

		for($expanded = 0; !$open->isEmpty() && $expanded < $maxNodes; ++$expanded){
			$key = $open->extract();
			if(isset($closed[$key])){ --$expanded; continue; }
			$closed[$key] = true;
			$current = $nodes[$key];
			$distance = $this->heuristic($current[0], $current[1], $current[2], $goalX, $goalY, $goalZ);
			if($distance < $bestDistance){ $bestDistance = $distance; $bestKey = $key; }
			if(abs($current[0] - $goalX) <= 1 && abs($current[2] - $goalZ) <= 1 && abs($current[1] - $goalY) <= 1){
				$path = $this->rebuildPath($nodes, $key);
				self::storePath($cacheKey, $path);
				return $path;
			}

			foreach([[1, 0], [-1, 0], [0, 1], [0, -1]] as $direction){
				$nx = $current[0] + $direction[0];
				$nz = $current[2] + $direction[1];
				if(abs($nx - $startX) > $range || abs($nz - $startZ) > $range) continue;
				$ny = $this->cachedWalkableY($walkableCache, $nx, $current[1], $nz);
				if($ny === null || abs($ny - $current[1]) > 1 || !$this->canTransition($current[0], $current[1], $current[2], $nx, $ny, $nz)) continue;
				$nextKey = self::nodeKey($nx, $ny, $nz);
				if(isset($closed[$nextKey])) continue;
				$g = $current[3] + 10 + abs($ny - $current[1]) * 4;
				if(!isset($nodes[$nextKey]) || $g < $nodes[$nextKey][3]){
					$nodes[$nextKey] = [$nx, $ny, $nz, $g, $key];
					$open->insert($nextKey, -($g + $this->heuristic($nx, $ny, $nz, $goalX, $goalY, $goalZ) * 10));
				}
			}
		}

		$path = $bestKey !== $startKey ? $this->rebuildPath($nodes, $bestKey) : [];
		self::storePath($cacheKey, $path);
		return $path;
	}

	private function findWalkableY(int $x, int $baseY, int $z){
		foreach([$baseY, $baseY + 1, $baseY - 1] as $y){
			if($this->canStandAt($x, $y, $z)) return $y;
		}
		return null;
	}

	private function canStandAt(int $x, int $y, int $z) : bool{
		$level = $this->mob->getLevel();
		$ground = $level->getBlockAt($x, $y - 1, $z);
		if(!$ground->isSolid() || $ground->isTransparent() || $this->isDangerous($ground->getId())) return false;
		if($level->getBlockAt($x, $y, $z)->isSolid()) return false;
		return $this->mob->getHeight() <= 1.2 || !$level->getBlockAt($x, $y + 1, $z)->isSolid();
	}

	private function canTransition(int $fromX, int $fromY, int $fromZ, int $toX, int $toY, int $toZ) : bool{
		if($toY > $fromY && !$this->mob->getLevel()->getBlockAt($toX, $fromY, $toZ)->isSolid()) return false;
		return true;
	}

	private function isDangerous(int $id) : bool{
		return $id === Block::LAVA || $id === Block::STILL_LAVA || $id === Block::FIRE || $id === Block::CACTUS;
	}

	private function hasDirectPath(Vector3 $goal, int $tick) : bool{
		$key = (int) floor($this->mob->x) . ":" . (int) floor($this->mob->y) . ":" . (int) floor($this->mob->z)
			. "|" . (int) floor($goal->x) . ":" . (int) floor($goal->y) . ":" . (int) floor($goal->z);
		if($key === $this->directPathKey && $tick < $this->directPathUntil) return $this->directPathResult;
		$this->directPathKey = $key;
		$this->directPathUntil = $tick + 5 + ($this->mob->getId() % 3);
		return $this->directPathResult = $this->calculateDirectPath($goal);
	}

	private function calculateDirectPath(Vector3 $goal) : bool{
		$dx = $goal->x - $this->mob->x;
		$dz = $goal->z - $this->mob->z;
		$distance = sqrt($dx * $dx + $dz * $dz);
		if($distance < 0.5) return true;
		$steps = (int) ($distance * 2);
		$lastX = (int) floor($this->mob->x);
		$lastY = (int) floor($this->mob->y);
		$lastZ = (int) floor($this->mob->z);
		for($i = 1; $i <= $steps; ++$i){
			$x = (int) floor($this->mob->x + $dx * ($i / $steps));
			$z = (int) floor($this->mob->z + $dz * ($i / $steps));
			if($x === $lastX && $z === $lastZ) continue;
			$y = $this->findWalkableY($x, $lastY, $z);
			if($y === null || abs($y - $lastY) > 1 || !$this->canTransition($lastX, $lastY, $lastZ, $x, $y, $z)) return false;
			if($y !== $lastY) return false;
			$lastX = $x; $lastY = $y; $lastZ = $z;
		}
		return true;
	}

	private function canReachNode(Vector3 $node) : bool{
		$y = $this->findWalkableY((int) floor($node->x), (int) floor($this->mob->y), (int) floor($node->z));
		return $y !== null && abs($y - $this->mob->y) <= 1.25;
	}

	private function consumeReachedNodes() : void{
		while(!empty($this->path)){
			$node = $this->path[0];
			$dx = $node->x - $this->mob->x;
			$dz = $node->z - $this->mob->z;
			if($dx * $dx + $dz * $dz > 0.45) break;
			array_shift($this->path);
			$this->lastDistance = null;
			$this->stuckTicks = 0;
		}
	}

	private function updateProgress() : void{
		$node = $this->path[0];
		$dx = $node->x - $this->mob->x;
		$dz = $node->z - $this->mob->z;
		$distance = $dx * $dx + $dz * $dz;
		if($this->lastDistance === null || $distance < $this->lastDistance - 0.02){
			$this->stuckTicks = 0;
		}else{
			++$this->stuckTicks;
		}
		$this->lastDistance = $distance;
	}

	private function rebuildPath(array $nodes, string $key) : array{
		$path = [];
		while(isset($nodes[$key]) && $nodes[$key][4] !== null){
			$node = $nodes[$key];
			$path[] = new Vector3($node[0] + 0.5, $node[1], $node[2] + 0.5);
			$key = $node[4];
		}
		return array_slice(array_reverse($path), 0, 24);
	}

	private function cachedWalkableY(array &$cache, int $x, int $y, int $z){
		$key = $x . ":" . $y . ":" . $z;
		if(array_key_exists($key, $cache)) return $cache[$key];
		return $cache[$key] = $this->findWalkableY($x, $y, $z);
	}

	private function heuristic(int $x, int $y, int $z, int $gx, int $gy, int $gz) : int{
		return abs($gx - $x) + abs($gy - $y) + abs($gz - $z);
	}

	private static function nodeKey(int $x, int $y, int $z) : string{
		return $x . ":" . $y . ":" . $z;
	}

	private function cacheKey(int $sx, int $sy, int $sz, int $gx, int $gy, int $gz, int $range) : string{
		return $this->mob->getLevel()->getId() . "|" . self::nodeKey($sx, $sy, $sz) . "|" . self::nodeKey($gx, $gy, $gz) . "|" . $range . "|" . ($this->mob->getHeight() > 1.2 ? 2 : 1);
	}

	private static function cachedPath(string $key){
		self::rotateCache();
		return isset(self::$pathCache[$key]) ? self::$pathCache[$key] : null;
	}

	private static function storePath(string $key, array $path) : void{
		self::rotateCache();
		self::$pathCache[$key] = $path;
	}

	private static function rotateCache() : void{
		$bucket = (int) floor(Server::getInstance()->getTick() / 20);
		if(self::$cacheBucket !== $bucket){
			self::$cacheBucket = $bucket;
			self::$pathCache = [];
		}
	}
}
