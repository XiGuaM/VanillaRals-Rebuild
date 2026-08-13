<?php

declare(strict_types=1);

namespace pocketmine\level\generator\object\common;

final class OreTypeHolder{

	public function __construct(public OreType $type, public int $value)
	{
	}
}
