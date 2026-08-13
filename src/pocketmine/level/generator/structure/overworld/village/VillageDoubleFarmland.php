<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\village;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\structure\BlockState;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\StructurePiece;
use pocketmine\utils\Random;

class VillageDoubleFarmland extends VillagePiece {
	private BlockState $cropA;
	private BlockState $cropB;
	private BlockState $cropC;
	private BlockState $cropD;

	public function __construct(?VillageStart $start, int $genDepth, Random $random, BoundingBox $boundingBox, int $orientation) {
		parent::__construct($start, $genDepth);
		$this->setOrientation($orientation);
		$this->boundingBox = $boundingBox;
		$this->cropA = $this->selectCrops($random);
		$this->cropB = $this->selectCrops($random);
		$this->cropC = $this->selectCrops($random);
		$this->cropD = $this->selectCrops($random);
	}

	private function selectCrops(Random $random) : BlockState {
		$choice = $random->nextBoundedInt(10);
		if ($choice < 2) {
			return new BlockState(BlockIds::CARROT_BLOCK, 0);
		} elseif ($choice < 4) {
			return new BlockState(BlockIds::POTATO_BLOCK, 0);
		} elseif ($choice == 4) {
			return new BlockState(BlockIds::BEETROOT_BLOCK, 0);
		} else {
			return new BlockState(BlockIds::WHEAT_BLOCK, 0);
		}
	}

	public static function createPiece(?VillageStart $start, array $pieces, Random $random, int $x, int $y, int $z, int $orientation, int $genDepth) : ?self {
		$boundingBox = BoundingBox::orientBox($x, $y, $z, 0, 0, 0, 13, 4, 9, $orientation);
		return self::isOkBox($boundingBox) && StructurePiece::findCollisionPiece($pieces, $boundingBox) === null ?
			new self($start, $genDepth, $random, $boundingBox, $orientation) : null;
	}

	public function getType() : string {
		return "ViDF";
	}

	public function postProcess(ChunkManager $level, Random $random, BoundingBox $boundingBox, int $chunkX, int $chunkZ) : bool {
		if ($this->horizPos < 0) {
			$this->horizPos = $this->getAverageGroundHeight($level, $boundingBox);
			if ($this->horizPos < 0) {
				return true;
			}
			$this->boundingBox->move(0, $this->horizPos - $this->boundingBox->y1 + 3, 0);
		}

		$log = $this->getSpecificBlock(new BlockState(BlockIds::LOG, 0));
		$farmland = new BlockState(BlockIds::FARMLAND, 0);
		$water = new BlockState(BlockIds::WATER, 0);
		$dirt = new BlockState(BlockIds::DIRT, 0);
		$air = BlockState::AIR();

		$this->generateBox($level, $boundingBox, 0, 1, 0, 12, 4, 8, $air, $air, false);
		$this->generateBox($level, $boundingBox, 1, 0, 1, 2, 0, 7, $farmland, $farmland, false);
		$this->generateBox($level, $boundingBox, 4, 0, 1, 5, 0, 7, $farmland, $farmland, false);
		$this->generateBox($level, $boundingBox, 7, 0, 1, 8, 0, 7, $farmland, $farmland, false);
		$this->generateBox($level, $boundingBox, 10, 0, 1, 11, 0, 7, $farmland, $farmland, false);
		$this->generateBox($level, $boundingBox, 0, 0, 0, 0, 0, 8, $log, $log, false);
		$this->generateBox($level, $boundingBox, 6, 0, 0, 6, 0, 8, $log, $log, false);
		$this->generateBox($level, $boundingBox, 12, 0, 0, 12, 0, 8, $log, $log, false);
		$this->generateBox($level, $boundingBox, 1, 0, 0, 11, 0, 0, $log, $log, false);
		$this->generateBox($level, $boundingBox, 1, 0, 8, 11, 0, 8, $log, $log, false);
		$this->generateBox($level, $boundingBox, 3, 0, 1, 3, 0, 7, $water, $water, false);
		$this->generateBox($level, $boundingBox, 9, 0, 1, 9, 0, 7, $water, $water, false);

		for ($z = 1; $z <= 7; $z++) {
			$maxAge = 7;
			$minAge = (int) ($maxAge / 3);
			$this->placeBlock($level, new BlockState($this->cropA->getId(), $random->nextBoundedInt($maxAge - $minAge + 1) + $minAge), 1, 1, $z, $boundingBox);
			$this->placeBlock($level, new BlockState($this->cropA->getId(), $random->nextBoundedInt($maxAge - $minAge + 1) + $minAge), 2, 1, $z, $boundingBox);
			$this->placeBlock($level, new BlockState($this->cropB->getId(), $random->nextBoundedInt($maxAge - $minAge + 1) + $minAge), 4, 1, $z, $boundingBox);
			$this->placeBlock($level, new BlockState($this->cropB->getId(), $random->nextBoundedInt($maxAge - $minAge + 1) + $minAge), 5, 1, $z, $boundingBox);
			$this->placeBlock($level, new BlockState($this->cropC->getId(), $random->nextBoundedInt($maxAge - $minAge + 1) + $minAge), 7, 1, $z, $boundingBox);
			$this->placeBlock($level, new BlockState($this->cropC->getId(), $random->nextBoundedInt($maxAge - $minAge + 1) + $minAge), 8, 1, $z, $boundingBox);
			$this->placeBlock($level, new BlockState($this->cropD->getId(), $random->nextBoundedInt($maxAge - $minAge + 1) + $minAge), 10, 1, $z, $boundingBox);
			$this->placeBlock($level, new BlockState($this->cropD->getId(), $random->nextBoundedInt($maxAge - $minAge + 1) + $minAge), 11, 1, $z, $boundingBox);
		}

		for ($x = 0; $x < 13; $x++) {
			for ($z = 0; $z < 9; $z++) {
				$this->fillAirColumnUp($level, $x, 4, $z, $boundingBox);
				$this->fillColumnDown($level, $dirt, $x, -1, $z, $boundingBox);
			}
		}

		return true;
	}
}
