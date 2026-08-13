<?php

declare(strict_types=1);

namespace pocketmine\entity\ai\behavior;

final class SwimmingBehavior extends MobBehavior{
	public function getName() : string{ return "swimming"; }
	public function canStart(int $tick) : bool{ return $this->mob->canUseSwimmingBehavior(); }
	public function tick(int $tick) : void{ $this->mob->behaviorTickSwimming($tick); }
}
