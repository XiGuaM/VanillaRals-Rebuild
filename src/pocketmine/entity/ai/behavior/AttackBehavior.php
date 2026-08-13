<?php

declare(strict_types=1);

namespace pocketmine\entity\ai\behavior;

final class AttackBehavior extends MobBehavior{
	public function getName() : string{ return "attack"; }
	public function canStart(int $tick) : bool{ return $this->mob->canUseCombatBehavior(); }
	public function tick(int $tick) : void{ $this->mob->behaviorTickCombat($tick); }
	public function getMutexBits() : int{ return self::MUTEX_MOVE; }
}
