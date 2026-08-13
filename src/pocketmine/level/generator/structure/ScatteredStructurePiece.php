<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure;

use pocketmine\block\BlockIds;
use pocketmine\level\ChunkManager;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function in_array;
use function max;

abstract class ScatteredStructurePiece {
	private const PLANTS = [
		BlockIds::LOG,
		BlockIds::LEAVES,
		BlockIds::TALL_GRASS,
		BlockIds::DEAD_BUSH,
		BlockIds::DANDELION,
		BlockIds::RED_FLOWER,
		BlockIds::BROWN_MUSHROOM,
		BlockIds::RED_MUSHROOM,
		BlockIds::CACTUS,
		BlockIds::SUGARCANE_BLOCK,
		BlockIds::PUMPKIN,
		BlockIds::BROWN_MUSHROOM_BLOCK,
		BlockIds::RED_MUSHROOM_BLOCK,
		BlockIds::MELON_BLOCK,
		BlockIds::VINE,
		BlockIds::WATER_LILY,
		BlockIds::COCOA_BLOCK,
		BlockIds::LEAVES2,
		BlockIds::LOG2,
		BlockIds::DOUBLE_PLANT
	];

	/** @var StructureBoundingBox */
	protected $boundingBox;
	/** @var int */
	private $horizPos = -1;

	public function __construct(Vector3 $pos, Vector3 $size) {
		$this->boundingBox = new StructureBoundingBox(
			$pos,
			new Vector3($pos->x + $size->x - 1, $pos->y + $size->y - 1, $pos->z + $size->z - 1)
		);
	}

	public function getBoundingBox() : StructureBoundingBox {
		return $this->boundingBox;
	}

	protected function adjustHorizPos(ChunkManager $level) : void {
		if ($this->horizPos >= 0) {
			return;
		}

		$sumY = 0;
		$blockCount = 0;
		$min = $this->boundingBox->getMin();
		$max = $this->boundingBox->getMax();

		for ($x = $min->x; $x <= $max->x; $x++) {
			for ($z = $min->z; $z <= $max->z; $z++) {
				$chunk = $level->getChunk($x >> 4, $z >> 4);
				$y = $chunk->getHighestBlockAt($x & 0xF, $z & 0xF);
				$id = $level->getBlockIdAt($x, $y - 1, $z);

				while (in_array($id, self::PLANTS, true) && $y > 1) {
					$y--;
					$id = $level->getBlockIdAt($x, $y - 1, $z);
				}

				$sumY += max(64, $y + 1);
				$blockCount++;
			}
		}

		$this->horizPos = (int) ($sumY / $blockCount);
		$this->boundingBox->offset(new Vector3(0, $this->horizPos - $min->y, 0));
	}

	abstract public function generate(ChunkManager $world, Random $random) : void;
}
