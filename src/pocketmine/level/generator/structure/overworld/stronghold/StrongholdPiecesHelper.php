<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\utils\Random;
use function abs;
use function array_search;
use function array_values;

class StrongholdPiecesHelper {

	/** @var StrongholdPieceWeight[] */
	public static array $currentPieces = [];
	public static ?string $imposedPiece = null;
	public static int $totalWeight = 0;

	public static function resetPieces() : void {
		self::$currentPieces = [];

		$weights = [
			new StrongholdPieceWeight(StrongholdStraight::class, 40, 0),
			new StrongholdPieceWeight(StrongholdPrisonHall::class, 5, 5),
			new StrongholdPieceWeight(StrongholdLeftTurn::class, 20, 0),
			new StrongholdPieceWeight(StrongholdRightTurn::class, 20, 0),
			new StrongholdPieceWeight(StrongholdRoomCrossing::class, 10, 6),
			new StrongholdPieceWeight(StrongholdStraightStairsDown::class, 5, 5),
			new StrongholdPieceWeight(StrongholdStairsDown::class, 5, 5),
			new StrongholdPieceWeight(StrongholdFiveCrossing::class, 5, 4),
			new StrongholdPieceWeight(StrongholdChestCorridor::class, 5, 4),
			new StrongholdPieceWeight(StrongholdLibrary::class, 10, 2, 4),
			new StrongholdPieceWeight(StrongholdPortalRoom::class, 20, 1, 5)
		];

		foreach ($weights as $weight) {
			$weight->placeCount = 0;
			self::$currentPieces[] = $weight;
		}

		self::$imposedPiece = null;
	}

	public static function updatePieceWeight() : bool {
		$success = false;
		self::$totalWeight = 0;

		foreach (self::$currentPieces as $weight) {
			if ($weight->maxPlaceCount > 0 && $weight->placeCount < $weight->maxPlaceCount) {
				$success = true;
			}
			self::$totalWeight += $weight->weight;
		}

		return $success;
	}

	public static function findAndCreatePieceFactory(string $pieceClass, array &$pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?StrongholdPiece {
		switch ($pieceClass) {
			case StrongholdStraight::class:
				return StrongholdStraight::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case StrongholdPrisonHall::class:
				return StrongholdPrisonHall::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case StrongholdLeftTurn::class:
				return StrongholdLeftTurn::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case StrongholdRightTurn::class:
				return StrongholdRightTurn::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case StrongholdRoomCrossing::class:
				return StrongholdRoomCrossing::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case StrongholdStraightStairsDown::class:
				return StrongholdStraightStairsDown::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case StrongholdStairsDown::class:
				return StrongholdStairsDown::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case StrongholdFiveCrossing::class:
				return StrongholdFiveCrossing::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case StrongholdChestCorridor::class:
				return StrongholdChestCorridor::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case StrongholdLibrary::class:
				return StrongholdLibrary::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case StrongholdPortalRoom::class:
				return StrongholdPortalRoom::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
		}
		return null;
	}

	public static function generatePieceFromSmallDoor(StrongholdStart $piece, array &$pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?StrongholdPiece {
		if (self::updatePieceWeight()) {
			if (self::$imposedPiece !== null) {
				$result = self::findAndCreatePieceFactory(self::$imposedPiece, $pieces, $random, $x, $y, $z, $orientation, $genDepth);
				self::$imposedPiece = null;
				if ($result !== null) {
					return $result;
				}
			}

			for ($i = 0; $i < 5; $i++) {
				$target = $random->nextBoundedInt(self::$totalWeight);

				foreach (self::$currentPieces as $weight) {
					$target -= $weight->weight;

					if ($target < 0) {
						if (!$weight->doPlace($genDepth) || $weight === $piece->previousPiece) {
							break;
						}

						$result = self::findAndCreatePieceFactory($weight->pieceClass, $pieces, $random, $x, $y, $z, $orientation, $genDepth);
						if ($result !== null) {
							$weight->placeCount++;
							$piece->previousPiece = $weight;

							if (!$weight->isValid()) {
								$key = array_search($weight, self::$currentPieces, true);
								if ($key !== false) {
									unset(self::$currentPieces[$key]);
									self::$currentPieces = array_values(self::$currentPieces);
								}
							}
							return $result;
						}
					}
				}
			}

			$boundingBox = StrongholdFillerCorridor::findPieceBox($pieces, $random, $x, $y, $z, $orientation);
			if ($boundingBox !== null && $boundingBox->y0 > 1) {
				return new StrongholdFillerCorridor($genDepth, $boundingBox, $orientation);
			}
		}

		return null;
	}

	public static function generateAndAddPiece(StrongholdStart $start, array &$pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : void {
		if ($genDepth > 50) {
			return;
		}
		if (abs($x - $start->getBoundingBox()->x0) <= 112 && abs($z - $start->getBoundingBox()->z0) <= 112) {
			$piece = self::generatePieceFromSmallDoor($start, $pieces, $random, $x, $y, $z, $orientation, $genDepth + 1);
			if ($piece !== null) {
				$pieces[] = $piece;
				$start->pendingChildren[] = $piece;
			}
		}
	}
}
