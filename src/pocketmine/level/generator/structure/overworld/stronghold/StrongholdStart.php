<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class StrongholdStart extends StrongholdStairsDown {
	/** @var StructurePiece[] */
	public array $pendingChildren = [];
	public ?StrongholdPieceWeight $previousPiece = null;
	public ?StrongholdPortalRoom $portalRoomPiece = null;

	public function __construct(Random $random, int $x, int $z) {
		parent::__construct(0, $random, $x, $z);
	}

	public function getType() : string {
		return "SHStart";
	}

	public function addChildren(StructurePiece $piece, array &$pieces, Random $random) : void {
		parent::addChildren($piece, $pieces, $random);
	}
}
