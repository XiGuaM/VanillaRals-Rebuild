<?php

declare(strict_types=1);

namespace pocketmine\level\generator\biomegrid\utils;

use pocketmine\level\generator\biomegrid\MapLayer;

final class MapLayerPair{

	public function __construct(public MapLayer $high_resolution, public ?MapLayer $low_resolution)
	{
	}
}
