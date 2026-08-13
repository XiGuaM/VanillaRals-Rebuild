<?php

declare(strict_types=1);

namespace pocketmine\entity\ai\behavior;

final class WanderBehavior extends MobBehavior{
	public function getName() : string{ return "wander"; }
	public function canStart(int $tick) : bool{ return true; }
	public function tick(int $tick) : void{ $this->mob->behaviorTickWander($tick); }
	public function getMutexBits() : int{ return self::MUTEX_MOVE; }
}
