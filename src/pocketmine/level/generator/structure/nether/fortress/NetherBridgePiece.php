<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

abstract class NetherBridgePiece extends StructurePiece {

	public function __construct(int $genDepth) {
		parent::__construct($genDepth);
	}

	protected static function isOkBox(?BoundingBox $boundingBox) : bool {
		return $boundingBox !== null && $boundingBox->y0 > 10;
	}

	protected function generateChildForward(NetherBridgeStart $start, array &$pieces, Random $random, int $horizontalOffset, int $yOffset, bool $isCastle) : void {
		$orientation = $this->getOrientation();
		if ($orientation !== null) {
			match ($orientation) {
				1 => NetherBridgePiecesHelper::generateAndAddPiece($start, $pieces, $random,
					$this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z1 + 1, $orientation, $this->getGenDepth(), $isCastle),
				2 => NetherBridgePiecesHelper::generateAndAddPiece($start, $pieces, $random,
					$this->boundingBox->x0 - 1, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z0 + $horizontalOffset, $orientation, $this->getGenDepth(), $isCastle),
				3 => NetherBridgePiecesHelper::generateAndAddPiece($start, $pieces, $random,
					$this->boundingBox->x1 + 1, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z0 + $horizontalOffset, $orientation, $this->getGenDepth(), $isCastle),
				default => NetherBridgePiecesHelper::generateAndAddPiece($start, $pieces, $random,
					$this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z0 - 1, $orientation, $this->getGenDepth(), $isCastle),
			};
		}
	}

	protected function generateChildLeft(NetherBridgeStart $start, array &$pieces, Random $random, int $yOffset, int $horizontalOffset, bool $isCastle) : void {
		$orientation = $this->getOrientation();
		if ($orientation !== null) {
			match ($orientation) {
				2, 3 => NetherBridgePiecesHelper::generateAndAddPiece($start, $pieces, $random,
					$this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z0 - 1, 0, $this->getGenDepth(), $isCastle),
				default => NetherBridgePiecesHelper::generateAndAddPiece($start, $pieces, $random,
					$this->boundingBox->x0 - 1, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z0 + $horizontalOffset, 2, $this->getGenDepth(), $isCastle),
			};
		}
	}

	protected function generateChildRight(NetherBridgeStart $start, array &$pieces, Random $random, int $yOffset, int $horizontalOffset, bool $isCastle) : void {
		$orientation = $this->getOrientation();
		if ($orientation !== null) {
			match ($orientation) {
				2, 3 => NetherBridgePiecesHelper::generateAndAddPiece($start, $pieces, $random,
					$this->boundingBox->x0 + $horizontalOffset, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z1 + 1, 1, $this->getGenDepth(), $isCastle),
				default => NetherBridgePiecesHelper::generateAndAddPiece($start, $pieces, $random,
					$this->boundingBox->x1 + 1, $this->boundingBox->y0 + $yOffset,
					$this->boundingBox->z0 + $horizontalOffset, 3, $this->getGenDepth(), $isCastle),
			};
		}
	}
}
