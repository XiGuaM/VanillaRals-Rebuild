<?php

declare(strict_types=1);

namespace pocketmine\entity\ai\behavior;

final class NearestAttackableTargetBehavior extends MobBehavior{
	public function getName() : string{ return "nearest_attackable_target"; }
	public function canStart(int $tick) : bool{ return true; }
	public function tick(int $tick) : void{ $this->mob->behaviorTickTargeting($tick); }
}
