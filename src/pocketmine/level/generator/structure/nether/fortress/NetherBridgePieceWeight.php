<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

class NetherBridgePieceWeight {
	public int $placeCount = 0;

	public function __construct(public string $pieceClass, public int $weight, public int $maxPlaceCount, public bool $allowInRow = false)
	{
	}

	public function doPlace() : bool {
		return $this->maxPlaceCount === 0 || $this->placeCount < $this->maxPlaceCount;
	}

	public function isValid() : bool {
		return $this->maxPlaceCount === 0 || $this->placeCount < $this->maxPlaceCount;
	}
}
