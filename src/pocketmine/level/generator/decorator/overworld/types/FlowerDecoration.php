<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\overworld\types;

final class FlowerDecoration{

	public function __construct(public int $block, public int $data, public int $weight)
	{
	}
}
