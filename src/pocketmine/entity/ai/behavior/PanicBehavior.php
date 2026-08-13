<?php

declare(strict_types=1);

namespace pocketmine\entity\ai\behavior;

final class PanicBehavior extends MobBehavior{
	public function getName() : string{ return "panic"; }
	public function canStart(int $tick) : bool{ return $this->mob->canUsePanicBehavior($tick); }
	public function tick(int $tick) : void{ $this->mob->behaviorTickPanic($tick); }
	public function getMutexBits() : int{ return self::MUTEX_MOVE; }
}
