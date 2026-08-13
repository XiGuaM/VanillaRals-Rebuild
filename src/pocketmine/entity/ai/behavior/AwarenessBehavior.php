<?php

declare(strict_types=1);

namespace pocketmine\entity\ai\behavior;

final class AwarenessBehavior extends MobBehavior{
	public function getName() : string{ return "awareness"; }
	public function canStart(int $tick) : bool{ return true; }
	public function tick(int $tick) : void{ $this->mob->behaviorTickAwareness($tick); }
}
