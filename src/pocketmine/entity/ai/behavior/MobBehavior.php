<?php

declare(strict_types=1);

namespace pocketmine\entity\ai\behavior;

use pocketmine\entity\Mob;

abstract class MobBehavior extends Behavior{
	protected $mob;

	public function __construct(Mob $mob){
		$this->mob = $mob;
	}
}
