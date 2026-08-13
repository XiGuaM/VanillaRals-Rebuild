<?php

declare(strict_types=1);

namespace pocketmine\entity\ai\behavior;

abstract class Behavior{
	const MUTEX_NONE = 0;
	const MUTEX_MOVE = 1;

	abstract public function getName() : string;

	abstract public function canStart(int $tick) : bool;

	public function canContinue(int $tick) : bool{
		return $this->canStart($tick);
	}

	public function start(int $tick) : void{}

	abstract public function tick(int $tick) : void;

	public function stop(int $tick) : void{}

	public function getMutexBits() : int{
		return self::MUTEX_NONE;
	}
}
