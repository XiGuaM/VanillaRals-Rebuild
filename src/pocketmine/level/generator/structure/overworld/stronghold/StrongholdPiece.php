<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\stronghold;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

abstract class StrongholdPiece extends StructurePiece {

	public const DOOR_OPENING = 0;
	public const DOOR_WOOD = 1;
	public const DOOR_GRATES = 2;
	public const DOOR_IRON = 3;

	protected int $entryDoor = self::DOOR_OPENING;

	public function __construct(int $genDepth) {
		parent::__construct($genDepth);
	}

	protected static function isOkBox(?BoundingBox $boundingBox) : bool {
		return $boundingBox !== null && $boundingBox->y0 > 10;
	}

	protected function generateSmallDoor(ChunkManager $level, BoundingBox $boundingBox, int $type, int $x, int $y, int $z) : void {
		$stoneBricks = new BlockState(BlockIds::STONE_BRICKS, 0);
		$air = BlockState::AIR();
		$ironBars = new BlockState(BlockIds::IRON_BARS, 0);
		$oakDoor = new BlockState(BlockIds::WOODEN_DOOR_BLOCK, 0);
		$ironDoor = new BlockState(BlockIds::IRON_DOOR_BLOCK, 0);

		switch ($type) {
			case self::DOOR_OPENING:
				$this->generateBox($level, $boundingBox, $x, $y, $z, $x + 2, $y + 2, $z, $air, $air, false);
				break;
			case self::DOOR_WOOD:
				$this->placeBlock($level, $stoneBricks, $x, $y, $z, $boundingBox);
				$this->placeBlock($level, $stoneBricks, $x, $y + 1, $z, $boundingBox);
				$this->placeBlock($level, $stoneBricks, $x, $y + 2, $z, $boundingBox);
				$this->placeBlock($level, $stoneBricks, $x + 1, $y + 2, $z, $boundingBox);
				$this->placeBlock($level, $stoneBricks, $x + 2, $y + 2, $z, $boundingBox);
				$this->placeBlock($level, $stoneBricks, $x + 2, $y + 1, $z, $boundingBox);
				$this->placeBlock($level, $stoneBricks, $x + 2, $y, $z, $boundingBox);
				$this->placeBlock($level, $oakDoor, $x + 1, $y, $z, $boundingBox);
				$this->placeBlock($level, new BlockState($oakDoor->getId(), 8), $x + 1, $y + 1, $z, $boundingBox);
				break;
			case self::DOOR_GRATES:
				$this->placeBlock($level, $air, $x + 1, $y, $z, $boundingBox);
				$this->placeBlock($level, $air, $x + 1, $y + 1, $z, $boundingBox);
				$this->placeBlock($level, $ironBars, $x, $y, $z, $boundingBox);
				$this->placeBlock($level, $ironBars, $x, $y + 1, $z, $boundingBox);
				$this->placeBlock($level, $ironBars, $x, $y + 2, $z, $boundingBox);
				$this->placeBlock($level, $ironBars, $x + 1, $y + 2, $z, $boundingBox);
				$this->placeBlock($level, $ironBars, $x + 2, $y + 2, $z, $boundingBox);
				$this->placeBlock($level, $ironBars, $x + 2, $y + 1, $z, $boundingBox);
				$this->placeBlock($level, $ironBars, $x + 2, $y, $z, $boundingBox);
				break;
			case self::DOOR_IRON:
				$this->placeBlock($level, $stoneBricks, $x, $y, $z, $boundingBox);
				$this->placeBlock($level, $stoneBricks, $x, $y + 1, $z, $boundingBox);
				$this->placeBlock($level, $stoneBricks, $x, $y + 2, $z, $boundingBox);
				$this->placeBlock($level, $stoneBricks, $x + 1, $y + 2, $z, $boundingBox);
				$this->placeBlock($level, $stoneBricks, $x + 2, $y + 2, $z, $boundingBox);
				$this->placeBlock($level, $stoneBricks, $x + 2, $y + 1, $z, $boundingBox);
				$this->placeBlock($level, $stoneBricks, $x + 2, $y, $z, $boundingBox);
				$this->placeBlock($level, $ironDoor, $x + 1, $y, $z, $boundingBox);
				$this->placeBlock($level, new BlockState($ironDoor->getId(), 8), $x + 1, $y + 1, $z, $boundingBox);
				$this->placeBlock($level, new BlockState(BlockIds::STONE_BUTTON, 1), $x + 2, $y + 1, $z + 1, $boundingBox);
				$this->placeBlock($level, new BlockState(BlockIds::STONE_BUTTON, 2), $x + 2, $y + 1, $z - 1, $boundingBox);
				break;
		}
	}

	protected function randomSmallDoor(Random $random) : int {
		$i = $random->nextBoundedInt(5);
		return match ($i) {
			2 => self::DOOR_WOOD,
			3 => self::DOOR_GRATES,
			4 => self::DOOR_IRON,
			default => self::DOOR_OPENING,
		};
	}

	protected function generateSmallDoorChildForward(StrongholdStart $piece, array &$pieces, Random $random, int $x, int $y) : void {
		$orientation = $this->getOrientation();
		if ($orientation !== null) {
			switch ($orientation) {
				case 0:
					StrongholdPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
						$this->boundingBox->x0 + $x, $this->boundingBox->y0 + $y, $this->boundingBox->z0 - 1, $orientation, $this->getGenDepth());
					break;
				case 1:
					StrongholdPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
						$this->boundingBox->x0 + $x, $this->boundingBox->y0 + $y, $this->boundingBox->z1 + 1, $orientation, $this->getGenDepth());
					break;
				case 2:
					StrongholdPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
						$this->boundingBox->x0 - 1, $this->boundingBox->y0 + $y, $this->boundingBox->z0 + $x, $orientation, $this->getGenDepth());
					break;
				case 3:
					StrongholdPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
						$this->boundingBox->x1 + 1, $this->boundingBox->y0 + $y, $this->boundingBox->z0 + $x, $orientation, $this->getGenDepth());
					break;
			}
		}
	}

	protected function generateSmallDoorChildLeft(StrongholdStart $piece, array &$pieces, Random $random, int $y, int $z) : void {
		$orientation = $this->getOrientation();
		if ($orientation !== null) {
			switch ($orientation) {
				case 0: case 1:
					StrongholdPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
						$this->boundingBox->x0 - 1, $this->boundingBox->y0 + $y, $this->boundingBox->z0 + $z, 2, $this->getGenDepth());
					break;
				case 2: case 3:
					StrongholdPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
						$this->boundingBox->x0 + $z, $this->boundingBox->y0 + $y, $this->boundingBox->z0 - 1, 0, $this->getGenDepth());
					break;
			}
		}
	}

	protected function generateSmallDoorChildRight(StrongholdStart $piece, array &$pieces, Random $random, int $y, int $z) : void {
		$orientation = $this->getOrientation();
		if ($orientation !== null) {
			switch ($orientation) {
				case 0: case 1:
					StrongholdPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
						$this->boundingBox->x1 + 1, $this->boundingBox->y0 + $y, $this->boundingBox->z0 + $z, 3, $this->getGenDepth());
					break;
				case 2: case 3:
					StrongholdPiecesHelper::generateAndAddPiece($piece, $pieces, $random,
						$this->boundingBox->x0 + $z, $this->boundingBox->y0 + $y, $this->boundingBox->z1 + 1, 1, $this->getGenDepth());
					break;
			}
		}
	}
}
