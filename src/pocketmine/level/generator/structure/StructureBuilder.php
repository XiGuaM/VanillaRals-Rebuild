<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\utils\Random;
use function array_sum;
//use pocketmine\Server;

class StructureBuilder {
	public function __construct(private ChunkManager $level, private ScatteredStructurePiece $structure)
	{
	}

	public function addRandomBlock(array &$blocks, int $weight, int $id, int $meta = 0) : void {
		$blocks[($id << 4) | $meta] = $weight;
	}

	public function getRandomBlock(Random $random, array $blocks) : int {
		$totalWeight = array_sum($blocks);
		$weight = $random->nextBoundedInt($totalWeight);
		foreach ($blocks as $fullId => $w) {
			$weight -= $w;
			if ($weight < 0) {
				return $fullId;
			}
		}
		return Block::AIR;
	}

/*    public function setTile(Vector3 $pos, string $id, ?CompoundTag $data = null): void {
		$vec = $this->translate($pos);
		$chunk = $this->level->getChunk($vec->x >> 4, $vec->z >> 4);
		$nbt = CompoundTag::create()
			->setString("id", $id)
			->setInt("x", $vec->x)
			->setInt("y", $vec->y)
			->setInt("z", $vec->z);

		if ($data !== null) {
			foreach ($data->getValue() as $key => $value) {
				$nbt->setTag($key, $value);
			}
		}

		// 延迟设置方块实体
		Server::getInstance()->getScheduler()->scheduleDelayedTask(new class($chunk, $nbt) extends \pocketmine\scheduler\Task {
			private $chunk;
			private $nbt;
			public function __construct(Chunk $chunk, CompoundTag $nbt) {
				$this->chunk = $chunk;
				$this->nbt = $nbt;
			}
			public function onRun(int $currentTick) {
				$this->chunk->getProvider()->getLevel()->setBlockEntity($this->nbt);
			}
		}, 1);
	}*/

	public function setBlock(Vector3 $pos, int $id, int $meta = 0) : void {
		$vec = $this->translate($pos);
		$this->level->setBlockIdAt($vec->x, $vec->y, $vec->z, $id);
		$this->level->setBlockDataAt($vec->x, $vec->y, $vec->z, $meta);
	}

	public function setBlockDownward(Vector3 $pos, int $id, int $meta = 0) : void {
		$vec = $this->translate($pos);
		$y = $vec->y;
		while (!$this->level->getBlockIdAt($vec->x, $y, $vec->z) != Block::AIR && $y > 1) {
			$this->level->setBlockIdAt($vec->x, $y, $vec->z, $id);
			$this->level->setBlockDataAt($vec->x, $y, $vec->z, $meta);
			$y--;
		}
	}

	public function setBlockWithRandomBlock(Vector3 $pos, Random $random, array $blocks) : void {
		$fullId = $this->getRandomBlock($random, $blocks);
		$this->setBlock($pos, $fullId >> 4, $fullId & 0xF);
	}

	public function fill(Vector3 $min, Vector3 $max, int $outerId, ?int $outerMeta = null, ?int $innerId = null, ?int $innerMeta = null) : void
	{
		for ($y = $min->y; $y <= $max->y; $y++) {
			for ($x = $min->x; $x <= $max->x; $x++) {
				for ($z = $min->z; $z <= $max->z; $z++) {
					$isBorder = ($x == $min->x || $x == $max->x ||
								 $z == $min->z || $z == $max->z ||
								 $y == $min->y || $y == $max->y);
					if ($isBorder) {
						$this->setBlock(new Vector3($x, $y, $z), $outerId, $outerMeta ?? 0);
					} else {
						$id = $innerId ?? $outerId;
						$meta = $innerMeta ?? ($outerMeta ?? 0);
						$this->setBlock(new Vector3($x, $y, $z), $id, $meta);
					}
				}
			}
		}
	}

	public function fillWithRandomBlock(Vector3 $min, Vector3 $max, Random $random, array $blocks) : void {
		for ($y = $min->y; $y <= $max->y; $y++) {
			for ($x = $min->x; $x <= $max->x; $x++) {
				for ($z = $min->z; $z <= $max->z; $z++) {
					$fullId = $this->getRandomBlock($random, $blocks);
					$this->setBlock(new Vector3($x, $y, $z), $fullId >> 4, $fullId & 0xF);
				}
			}
		}
	}

	private function translate(Vector3 $pos) : Vector3 {
		$min = $this->structure->getBoundingBox()->getMin();
		return $min->add($pos);
	}
}
