<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\utils\Random;
use function abs;
use function array_search;
use function array_values;

class NetherBridgePiecesHelper {

	public static function findAndCreateBridgePieceFactory(NetherBridgePieceWeight $weight, array &$pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?NetherBridgePiece {
		$class = $weight->pieceClass;

		switch ($class) {
			case NetherBridgeStraight::class:
				return NetherBridgeStraight::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case NetherBridgeCrossing::class:
				return NetherBridgeCrossing::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
			case NetherBridgeRoomCrossing::class:
				return NetherBridgeRoomCrossing::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
			case NetherBridgeStairsRoom::class:
				return NetherBridgeStairsRoom::createPiece($pieces, $x, $y, $z, $genDepth, $orientation);
			case NetherBridgeMonsterThrone::class:
				return NetherBridgeMonsterThrone::createPiece($pieces, $x, $y, $z, $genDepth, $orientation);
			case NetherBridgeCastleEntrance::class:
				return NetherBridgeCastleEntrance::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case NetherBridgeCastleSmallCorridor::class:
				return NetherBridgeCastleSmallCorridor::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
			case NetherBridgeCastleSmallCorridorRightTurn::class:
				return NetherBridgeCastleSmallCorridorRightTurn::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case NetherBridgeCastleSmallCorridorLeftTurn::class:
				return NetherBridgeCastleSmallCorridorLeftTurn::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			case NetherBridgeCastleCorridorStairs::class:
				return NetherBridgeCastleCorridorStairs::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
			case NetherBridgeCastleCorridorTBalcony::class:
				return NetherBridgeCastleCorridorTBalcony::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
			case NetherBridgeCastleSmallCorridorCrossing::class:
				return NetherBridgeCastleSmallCorridorCrossing::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
			case NetherBridgeCastleStalkRoom::class:
				return NetherBridgeCastleStalkRoom::createPiece($pieces, $x, $y, $z, $orientation, $genDepth);
		}
		return null;
	}

	public static function generatePiece(NetherBridgeStart $start, array &$pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth, bool $isCastle) : ?NetherBridgePiece {
		$availablePieces = $isCastle ? $start->availableCastlePieces : $start->availableBridgePieces;

		$total = self::updatePieceWeight($availablePieces);
		if ($total > 0 && $genDepth <= 30) {
			for ($i = 0; $i < 5; $i++) {
				$target = $random->nextBoundedInt($total);

				foreach ($availablePieces as $weight) {
					$target -= $weight->weight;
					if ($target < 0) {
						if (!$weight->doPlace() || ($weight === $start->previousPiece && !$weight->allowInRow)) {
							break;
						}

						$piece = self::findAndCreateBridgePieceFactory($weight, $pieces, $random, $x, $y, $z, $orientation, $genDepth);
						if ($piece !== null) {
							$weight->placeCount++;
							$start->previousPiece = $weight;

							if (!$weight->isValid()) {
								$key = array_search($weight, $availablePieces, true);
								if ($key !== false) {
									unset($availablePieces[$key]);
									$availablePieces = array_values($availablePieces);
									if ($isCastle) {
										$start->availableCastlePieces = $availablePieces;
									} else {
										$start->availableBridgePieces = $availablePieces;
									}
								}
							}
							return $piece;
						}
					}
				}
			}
		}

		return NetherBridgeEndFiller::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
	}

	public static function generateAndAddPiece(NetherBridgeStart $start, array &$pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth, bool $isCastle) : void {
		if (abs($x - $start->getBoundingBox()->x0) > 112 || abs($z - $start->getBoundingBox()->z0) > 112) {
			NetherBridgeEndFiller::createPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth);
			return;
		}

		$piece = self::generatePiece($start, $pieces, $random, $x, $y, $z, $orientation, $genDepth + 1, $isCastle);
		if ($piece !== null) {
			$pieces[] = $piece;
			$start->pendingChildren[] = $piece;
		}
	}

	private static function updatePieceWeight(array $weights) : int {
		$success = false;
		$total = 0;

		foreach ($weights as $weight) {
			if ($weight->maxPlaceCount > 0 && $weight->placeCount < $weight->maxPlaceCount) {
				$success = true;
			}
			$total += $weight->weight;
		}

		return $success ? $total : -1;
	}
}
