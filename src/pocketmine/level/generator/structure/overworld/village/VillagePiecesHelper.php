<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;
use function abs;
use function array_filter;
use function array_search;
use function array_values;
use function count;

class VillagePiecesHelper {

	public static function getStructureVillageWeightedPieceList(Random $random, int $size) : array {
		$weights = [];
		$weights[] = new VillagePieceWeight(VillageSimpleHouse::class, 4, $random->nextBoundedInt(2 + $size) + 2);
		$weights[] = new VillagePieceWeight(VillageSmallTemple::class, 20, $random->nextBoundedInt($size) + $size);
		$weights[] = new VillagePieceWeight(VillageBookHouse::class, 20, $random->nextBoundedInt($size) + $size);
		$weights[] = new VillagePieceWeight(VillageSmallHut::class, 3, $random->nextBoundedInt(2 + $size) + 2);
		$weights[] = new VillagePieceWeight(VillagePigHouse::class, 15, $random->nextBoundedInt($size) + $size);
		$weights[] = new VillagePieceWeight(VillageDoubleFarmland::class, 3, $random->nextBoundedInt(1 + $size) + 1);
		$weights[] = new VillagePieceWeight(VillageFarmland::class, 3, $random->nextBoundedInt(2 + $size) + 2);
		$weights[] = new VillagePieceWeight(VillageSmithy::class, 15, $random->nextBoundedInt(1 + $size) + 0);
		$weights[] = new VillagePieceWeight(VillageTwoRoomHouse::class, 8, $random->nextBoundedInt($size) + $size);
		$weights = array_filter($weights, function($weight) {
			return $weight->maxPlaceCount > 0;
		});
		return array_values($weights);
	}

	public static function updatePieceWeight(array $weights) : int {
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

	public static function findAndCreatePieceFactory(VillageStart $start, VillagePieceWeight $weight, array &$pieces, Random $random, int $x, int $y, int $z, int $orientation, int $componentType) : ?VillagePiece {
		$class = $weight->pieceClass;

		switch ($class) {
			case VillageSimpleHouse::class:
				return VillageSimpleHouse::createPiece($start, $pieces, $random, $x, $y, $z, $orientation, $componentType);
			case VillageSmallTemple::class:
				return VillageSmallTemple::createPiece($start, $pieces, $random, $x, $y, $z, $orientation, $componentType);
			case VillageBookHouse::class:
				return VillageBookHouse::createPiece($start, $pieces, $random, $x, $y, $z, $orientation, $componentType);
			case VillageSmallHut::class:
				return VillageSmallHut::createPiece($start, $pieces, $random, $x, $y, $z, $orientation, $componentType);
			case VillagePigHouse::class:
				return VillagePigHouse::createPiece($start, $pieces, $random, $x, $y, $z, $orientation, $componentType);
			case VillageDoubleFarmland::class:
				return VillageDoubleFarmland::createPiece($start, $pieces, $random, $x, $y, $z, $orientation, $componentType);
			case VillageFarmland::class:
				return VillageFarmland::createPiece($start, $pieces, $random, $x, $y, $z, $orientation, $componentType);
			case VillageSmithy::class:
				return VillageSmithy::createPiece($start, $pieces, $random, $x, $y, $z, $orientation, $componentType);
			case VillageTwoRoomHouse::class:
				return VillageTwoRoomHouse::createPiece($start, $pieces, $random, $x, $y, $z, $orientation, $componentType);
		}
		return null;
	}

	public static function generateAndAddPiece(VillageStart $start, array &$pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?VillagePiece {
		$total = self::updatePieceWeight($start->availablePieces);
		if ($total > 0) {
			for ($i = 0; $i < 5; $i++) {
				$target = $random->nextBoundedInt($total);

				foreach ($start->availablePieces as $weight) {
					$target -= $weight->weight;
					if ($target < 0) {
						if (!$weight->doPlace($genDepth) || ($weight === $start->previousPiece && count($start->availablePieces) > 1)) {
							break;
						}

						$piece = self::findAndCreatePieceFactory($start, $weight, $pieces, $random, $x, $y, $z, $orientation, $genDepth);
						if ($piece !== null) {
							$weight->placeCount++;
							$start->previousPiece = $weight;

							if (!$weight->isValid()) {
								$key = array_search($weight, $start->availablePieces, true);
								if ($key !== false) {
									unset($start->availablePieces[$key]);
									$start->availablePieces = array_values($start->availablePieces);
								}
							}
							return $piece;
						}
					}
				}
			}

			$boundingBox = VillageLightPost::findPieceBox($start, $pieces, $random, $x, $y, $z, $orientation);
			if ($boundingBox !== null) {
				return new VillageLightPost($start, $genDepth, $random, $boundingBox, $orientation);
			}
		}
		return null;
	}

	public static function generatePieceFromSmallDoor(VillageStart $start, array &$pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?StructurePiece {
		if ($genDepth <= 50 && abs($x - $start->getBoundingBox()->x0) <= 112 && abs($z - $start->getBoundingBox()->z0) <= 112) {
			$piece = self::generateAndAddPiece($start, $pieces, $random, $x, $y, $z, $orientation, $genDepth + 1);
			if ($piece !== null) {
				$pieces[] = $piece;
				$start->pendingHouses[] = $piece;
				return $piece;
			}
		}
		return null;
	}

	public static function generateAndAddRoadPiece(VillageStart $start, array &$pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : void {
		if ($genDepth <= 3 + $start->size && abs($x - $start->getBoundingBox()->x0) <= 112 && abs($z - $start->getBoundingBox()->z0) <= 112) {
			$boundingBox = VillageStraightRoad::findPieceBox($start, $pieces, $random, $x, $y, $z, $orientation);
			if ($boundingBox !== null && $boundingBox->y0 > 10) {
				$piece = new VillageStraightRoad($start, $genDepth, $random, $boundingBox, $orientation);
				$pieces[] = $piece;
				$start->pendingRoads[] = $piece;
			}
		}
	}
}
