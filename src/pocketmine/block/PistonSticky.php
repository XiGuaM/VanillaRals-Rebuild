<?php

declare(strict_types=1);

namespace pocketmine\block;

class PistonSticky extends Piston {

	protected $id = self::STICKY_PISTON;

	public function getName() : string {
		return "Sticky Piston";
	}

	public function isSticky() : bool {
		return true;
	}
}
