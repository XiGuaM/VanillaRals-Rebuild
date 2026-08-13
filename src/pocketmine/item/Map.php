<?php

declare(strict_types=1);

namespace pocketmine\item;

class Map extends Item {

    public const TYPE_EXPLORER_MAP = 2;

	public function __construct($meta = 0, $count = 1) {
		parent::__construct(self::MAP, $meta, $count, "Map");
	}
}
