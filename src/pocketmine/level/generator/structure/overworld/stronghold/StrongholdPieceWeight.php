<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

class StrongholdPieceWeight {
	public int $placeCount = 0;

	public function __construct(public string $pieceClass, public int $weight, public int $maxPlaceCount, public int $minGenDepth = 0)
	{
	}

	public function doPlace(int $genDepth) : bool {
		return ($this->maxPlaceCount === 0 || $this->placeCount < $this->maxPlaceCount) && $genDepth > $this->minGenDepth;
	}

	public function isValid() : bool {
		return $this->maxPlaceCount === 0 || $this->placeCount < $this->maxPlaceCount;
	}
}
