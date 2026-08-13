<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\nether\fortress;

use pocketmine\utils\Random;

class NetherBridgeStart extends NetherBridgeCrossing {
	/** @var StructurePiece[] */
	public array $pendingChildren = [];
	public ?NetherBridgePieceWeight $previousPiece = null;
	/** @var NetherBridgePieceWeight[] */
	public array $availableBridgePieces = [];
	/** @var NetherBridgePieceWeight[] */
	public array $availableCastlePieces = [];

	public function __construct(Random $random, int $x, int $z) {
		parent::__construct($random, $x, $z);

		$bridgeWeights = [
			new NetherBridgePieceWeight(NetherBridgeStraight::class, 30, 0, true),
			new NetherBridgePieceWeight(NetherBridgeCrossing::class, 10, 4),
			new NetherBridgePieceWeight(NetherBridgeRoomCrossing::class, 10, 4),
			new NetherBridgePieceWeight(NetherBridgeStairsRoom::class, 10, 3),
			new NetherBridgePieceWeight(NetherBridgeMonsterThrone::class, 5, 2),
			new NetherBridgePieceWeight(NetherBridgeCastleEntrance::class, 5, 1)
		];

		$castleWeights = [
			new NetherBridgePieceWeight(NetherBridgeCastleSmallCorridor::class, 25, 0, true),
			new NetherBridgePieceWeight(NetherBridgeCastleSmallCorridorCrossing::class, 15, 5),
			new NetherBridgePieceWeight(NetherBridgeCastleSmallCorridorRightTurn::class, 5, 10),
			new NetherBridgePieceWeight(NetherBridgeCastleSmallCorridorLeftTurn::class, 5, 10),
			new NetherBridgePieceWeight(NetherBridgeCastleCorridorStairs::class, 10, 3, true),
			new NetherBridgePieceWeight(NetherBridgeCastleCorridorTBalcony::class, 7, 2),
			new NetherBridgePieceWeight(NetherBridgeCastleStalkRoom::class, 5, 2)
		];

		foreach ($bridgeWeights as $w) {
			$w->placeCount = 0;
			$this->availableBridgePieces[] = $w;
		}

		foreach ($castleWeights as $w) {
			$w->placeCount = 0;
			$this->availableCastlePieces[] = $w;
		}
	}

	public function getType() : string {
		return "NeStart";
	}
}
