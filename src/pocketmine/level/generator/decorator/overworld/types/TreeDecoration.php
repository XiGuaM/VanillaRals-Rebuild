<?php

declare(strict_types=1);

namespace pocketmine\level\generator\decorator\overworld\types;

use pocketmine\level\generator\object\overworld\tree\GenericTree;

final class TreeDecoration{

	/**
	 * @param class-string<GenericTree> $class
	 */
	public function __construct(public string $class, public int $weight)
	{
	}
}
