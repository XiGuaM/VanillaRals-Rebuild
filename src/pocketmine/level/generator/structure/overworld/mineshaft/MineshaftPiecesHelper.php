<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\mineshaft;

use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;
use function abs;

class MineshaftPiecesHelper {

	public static function createRandomShaftPiece(array &$pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth, int $type) : ?MineshaftPiece {
		$chance = $random->nextBoundedInt(100);
		if ($chance >= 80) {
			$boundingBox = MineshaftCrossing::findCrossing($pieces, $random, $x, $y, $z, $orientation);
			if ($boundingBox !== null) {
				return new MineshaftCrossing($genDepth, $boundingBox, $orientation, $type);
			}
		} elseif ($chance >= 70) {
			$boundingBox = MineshaftStairs::findStairs($pieces, $random, $x, $y, $z, $orientation);
			if ($boundingBox !== null) {
				return new MineshaftStairs($genDepth, $boundingBox, $orientation, $type);
			}
		} else {
			$boundingBox = MineshaftCorridor::findCorridorSize($pieces, $random, $x, $y, $z, $orientation);
			if ($boundingBox !== null) {
				return new MineshaftCorridor($genDepth, $random, $boundingBox, $orientation, $type);
			}
		}
		return null;
	}

	public static function generateAndAddPiece(StructurePiece $piece, array &$pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth, int $type) : ?MineshaftPiece {
		if ($genDepth <= 8 && abs($x - $piece->getBoundingBox()->x0) <= 80 && abs($z - $piece->getBoundingBox()->z0) <= 80) {
			$result = self::createRandomShaftPiece($pieces, $random, $x, $y, $z, $orientation, $genDepth + 1, $type);
			if ($result !== null) {
				$pieces[] = $result;
				$result->addChildren($piece, $pieces, $random);
			}
			return $result;
		}
		return null;
	}
}
