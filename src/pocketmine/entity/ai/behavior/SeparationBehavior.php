<?php

declare(strict_types=1);

namespace pocketmine\entity\ai\behavior;

final class SeparationBehavior extends MobBehavior{
	public function getName() : string{ return "entity_separation"; }
	public function canStart(int $tick) : bool{ return true; }
	public function tick(int $tick) : void{ $this->mob->behaviorTickSeparation($tick); }
}
