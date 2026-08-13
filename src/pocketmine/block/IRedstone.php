<?php

declare(strict_types=1);

namespace pocketmine\block;

interface IRedstone {

	function getStrongPower(int $face) : int;

	function getWeakPower(int $face) : int;

	function isPowerSource() : bool;

	function onRedstoneUpdate();
}
