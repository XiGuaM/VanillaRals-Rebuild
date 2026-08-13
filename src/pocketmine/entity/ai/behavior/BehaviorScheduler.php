<?php

declare(strict_types=1);

namespace pocketmine\entity\ai\behavior;

use function array_keys;
use function count;
use function usort;

final class BehaviorScheduler{
	private $entries = [];
	private $entriesByOrder = [];
	private $active = [];
	private $nextOrder = 0;

	public function add(int $priority, Behavior $behavior) : Behavior{
		$order = $this->nextOrder++;
		$entry = ["priority" => $priority, "order" => $order, "behavior" => $behavior];
		$this->entries[] = $entry;
		$this->entriesByOrder[$order] = $entry;
		usort($this->entries, static function(array $left, array $right) : int{
			return $left["priority"] === $right["priority"] ? $left["order"] <=> $right["order"] : $left["priority"] <=> $right["priority"];
		});
		return $behavior;
	}

	public function remove(Behavior $behavior, int $tick = 0) : void{
		foreach($this->entries as $index => $entry){
			if($entry["behavior"] !== $behavior) continue;
			if(isset($this->active[$entry["order"]])) $behavior->stop($tick);
			unset($this->active[$entry["order"]], $this->entriesByOrder[$entry["order"]], $this->entries[$index]);
		}
		$this->entries = array_values($this->entries);
	}

	public function tick(int $tick) : void{
		foreach(array_keys($this->active) as $order){
			$entry = $this->findByOrder($order);
			if($entry === null || !$entry["behavior"]->canContinue($tick)){
				if($entry !== null) $entry["behavior"]->stop($tick);
				unset($this->active[$order]);
			}
		}

		foreach($this->entries as $entry){
			$order = $entry["order"];
			if(isset($this->active[$order]) || !$entry["behavior"]->canStart($tick) || !$this->canRun($entry)) continue;
			$this->stopConflictingLowerPriority($entry, $tick);
			$this->active[$order] = true;
			$entry["behavior"]->start($tick);
		}

		foreach($this->entries as $entry){
			if(isset($this->active[$entry["order"]])) $entry["behavior"]->tick($tick);
		}
	}

	public function getDebugLines() : array{
		$lines = [];
		foreach($this->entries as $entry){
			$lines[] = ["priority" => $entry["priority"], "name" => $entry["behavior"]->getName(), "active" => isset($this->active[$entry["order"]])];
		}
		return $lines;
	}

	private function canRun(array $candidate) : bool{
		$bits = $candidate["behavior"]->getMutexBits();
		if($bits === Behavior::MUTEX_NONE) return true;
		foreach($this->entries as $entry){
			if(!isset($this->active[$entry["order"]])) continue;
			if(($bits & $entry["behavior"]->getMutexBits()) !== 0 && $entry["priority"] <= $candidate["priority"]) return false;
		}
		return true;
	}

	private function stopConflictingLowerPriority(array $candidate, int $tick) : void{
		$bits = $candidate["behavior"]->getMutexBits();
		if($bits === Behavior::MUTEX_NONE) return;
		foreach($this->entries as $entry){
			if(!isset($this->active[$entry["order"]]) || $entry["priority"] <= $candidate["priority"]) continue;
			if(($bits & $entry["behavior"]->getMutexBits()) === 0) continue;
			$entry["behavior"]->stop($tick);
			unset($this->active[$entry["order"]]);
		}
	}

	private function findByOrder(int $order){
		return isset($this->entriesByOrder[$order]) ? $this->entriesByOrder[$order] : null;
	}
}
