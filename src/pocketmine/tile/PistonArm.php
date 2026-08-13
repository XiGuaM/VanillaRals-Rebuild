<?php

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\block\Block;
use pocketmine\block\Flowable;
use pocketmine\block\IRedstone;
use pocketmine\block\MovingBlock;
use pocketmine\block\PistonHead;
use pocketmine\level\Level;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use function array_merge;
use function array_search;
use function count;
use function usort;

class PistonArm extends Spawnable {

	protected $progress = 0;
	protected $lastProgress = 0;

	protected $state = 0;
	protected $newState = 0;

	protected $sticky = 0;

	protected $breakBlocks = [];
	protected $attachedBlocks = [];

	protected $extend = false;

	public function __construct(Level $level, CompoundTag $nbt){
		if (isset($nbt->Progress)) {
			$this->progress = $nbt->Progress->getValue();
		}
		if (isset($nbt->LastProgress)) {
			$this->lastProgress = $nbt->LastProgress->getValue();
		}

		if (isset($nbt->State)) {
			$this->state = $nbt->State->getValue();
		}
		if (isset($nbt->NewState)) {
			$this->newState = $nbt->NewState->getValue();
		}

		if (isset($nbt->Sticky)) {
			$this->sticky = $nbt->Sticky->getValue();
		}

		if (isset($nbt->BreakBlocks)) {
			$this->breakBlocks = $nbt->BreakBlocks->getValue();
		}

		if (isset($nbt->AttchedBlocks)) {
			$this->attachedBlocks = $nbt->AttchedBlocks->getValue();
		}

		parent::__construct($level, $nbt);
		$this->scheduleUpdate();
	}

	public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->Progress = new FloatTag("Progress", $this->progress);
		$this->namedtag->LastProgress = new FloatTag("LastProgress", $this->lastProgress);
		$this->namedtag->State = new ByteTag("State", $this->state);
		$this->namedtag->NewState = new ByteTag("NewState", $this->newState);
		$this->namedtag->Sticky = new ByteTag("Sticky", $this->sticky);
		$this->namedtag->BreakBlocks = new ListTag("BreakBlocks", $this->breakBlocks, NBT::TAG_Int);
		$this->namedtag->AttchedBlocks = new ListTag("AttchedBlocks", $this->attachedBlocks, NBT::TAG_Int);
	}

	public function onUpdate() {
		if ($this->closed) {
			return false;
		}

		$extending = $this->state == 1 || $this->newState == 1 || ($this->state == 0 && $this->extend);
		$retracting = $this->state == 3 || $this->newState == 3 || ($this->state == 2 && !$this->extend);

		if ($extending) {
			if ($this->newState == 0) {
				$piston = $this->getBlock();
				$side = $this->getSide($piston->getFace());
				if ($this->getLevel()->getBlock($side)->getId() != 0) {
					$blocks = $this->recalculatePushBlocks();
					if (count($blocks) == 0) {
						$this->extend = false;
						return true;
					}

					$face = $piston->getFace();
					for ($i = 0; $i < count($blocks); ++$i) {
						$block = $blocks[$i];
						$pos = $block->asVector3()->getSide($face);
						if ($this->isBreakBlock($block)) {
							$this->getLevel()->useBreakOn($block);
							$this->breakBlocks[] = new IntTag("", $pos->getX());
							$this->breakBlocks[] = new IntTag("", $pos->getY());
							$this->breakBlocks[] = new IntTag("", $pos->getZ());
						} else {
							$this->getLevel()->setBlock($pos, new MovingBlock());
							$tile = $this->getLevel()->getTile($block);
							$this->getLevel()->setBlock($block, Block::get(0));
							$this->updateAroundRedstone($block->asVector3());
							$this->getLevel()->getBlock($pos)->setData($piston, $block, $tile);

							$this->attachedBlocks[] = new IntTag("", $pos->getX());
							$this->attachedBlocks[] = new IntTag("", $pos->getY());
							$this->attachedBlocks[] = new IntTag("", $pos->getZ());
						}
					}
				}

				$this->getLevel()->setBlock($side, new PistonHead($piston->getDamage()));

				$this->newState = 1;
				$this->onChanged();
				return true;
			}

			if ($this->newState == 1) {
				if ($this->state == 0) {
					$this->state = 1;
				}

				$this->lastProgress = $this->progress;
				if ($this->progress == 1) {
					$this->state = 2;
					$this->newState = 2;
				} else {
					$this->progress += 0.5;
				}

				$this->onChanged();

				if ($this->progress == 0.5) {
					$pk = new LevelSoundEventPacket();
					$pk->sound = 84;
					$pk->position = $this;
					$pk->extraData = -1;
					$pk->entityType = ":";
					$pk->isBabyMob = false;
					$pk->disableRelativeVolume = false;
					$this->getLevel()->addChunkPacket($this->getFloorX() >> 4, $this->getFloorZ() >> 4, $pk);
				} elseif ($this->progress == 1.0) {
					$restored = [];
					for ($i = 0; $i < count($this->attachedBlocks); $i += 3) {
						$x = $this->attachedBlocks[$i]->getValue();
						$y = $this->attachedBlocks[$i + 1]->getValue();
						$z = $this->attachedBlocks[$i + 2]->getValue();
						$pos = new Vector3($x, $y, $z);

						$block = $this->getLevel()->getBlock($pos);
						if ($block instanceof MovingBlock) {
							$moving = $this->getLevel()->getTile($pos);
							if($moving instanceof \pocketmine\tile\MovingBlock){ $moving->setBlock(false); $restored[] = $pos; }
						}
					}
					$this->notifyRestoredBlocks($restored);
					$this->attachedBlocks = [];
					$this->breakBlocks = [];
				}
			}
		} elseif ($retracting) {
			if ($this->state == 2) {
				$piston = $this->getBlock();

				$side = $this->getSide($piston->getFace());
				$this->getLevel()->setBlock($side, Block::get(0));

				if ($this->isSticky()) {
					$side = $this->getSide($piston->getFace(), 2);
					if ($this->getLevel()->getBlock($side)->getId() != 0) {
						$blocks = $this->recalculatePullBlocks();
						if (count($blocks) != 0) {
							$face = Facing::opposite($piston->getFace());
							for ($i = 0; $i < count($blocks); ++$i) {
								$block = $blocks[$i];
								$pos = $block->asVector3()->getSide($face);
								if ($this->isBreakBlock($block)) {
									$this->getLevel()->useBreakOn($block);
									$this->breakBlocks[] = new IntTag("", $pos->getX());
									$this->breakBlocks[] = new IntTag("", $pos->getY());
									$this->breakBlocks[] = new IntTag("", $pos->getZ());
								} else {
									$this->getLevel()->setBlock($pos, new MovingBlock());
									$tile = $this->getLevel()->getTile($block);
									$this->getLevel()->setBlock($block, Block::get(0));
									$this->updateAroundRedstone($block->asVector3());
									$this->getLevel()->getBlock($pos)->setData($piston, $block, $tile);

									$this->attachedBlocks[] = new IntTag("", $pos->getX());
									$this->attachedBlocks[] = new IntTag("", $pos->getY());
									$this->attachedBlocks[] = new IntTag("", $pos->getZ());
								}
							}
						}
					}
				}

				$this->state = 3;
				$this->newState = 3;

				$this->onChanged();
				return true;
			}

			if ($this->state == 3) {
				$this->lastProgress = $this->progress;
				if ($this->progress == 0) {
					$this->state = 0;
					$this->newState = 0;
				} else {
					$this->progress -= 0.5;
				}

				$this->onChanged();

				if ($this->progress == 0.5) {
					$pk = new LevelSoundEventPacket();
					$pk->sound = 83;
					$pk->position = $this;
					$pk->extraData = -1;
					$pk->entityType = ":";
					$pk->isBabyMob = false;
					$pk->disableRelativeVolume = false;
					$this->getLevel()->addChunkPacket($this->getFloorX() >> 4, $this->getFloorZ() >> 4, $pk);
				} elseif ($this->progress == 0) {
					$restored = [];
					for ($i = 0; $i < count($this->attachedBlocks); $i += 3) {
						$x = $this->attachedBlocks[$i]->getValue();
						$y = $this->attachedBlocks[$i + 1]->getValue();
						$z = $this->attachedBlocks[$i + 2]->getValue();
						$pos = new Vector3($x, $y, $z);

						$block = $this->getLevel()->getBlock($pos);
						if ($block instanceof MovingBlock) {
							$moving = $this->getLevel()->getTile($pos);
							if($moving instanceof \pocketmine\tile\MovingBlock){ $moving->setBlock(false); $restored[] = $pos; }
						}
					}
					$this->notifyRestoredBlocks($restored);
					$this->attachedBlocks = [];
					$this->breakBlocks = [];
				}
			}
		}

		return true;
	}

	private function updateAroundRedstone(Vector3 $pos) {
		$direction = Facing::ALL;
		for ($i = 0; $i < count($direction); ++$i) {
			$block = $this->getLevel()->getBlock($pos->getSide($direction[$i]));
			if ($block instanceof IRedstone) {
				$block->onRedstoneUpdate();
			}
		}
	}

	private function notifyRestoredBlocks(array $positions) : void{
		foreach($positions as $pos){
			$block = $this->getLevel()->getBlock($pos);
			$block->onUpdate(Level::BLOCK_UPDATE_NORMAL);
			$this->getLevel()->updateAround($pos);
			if($block instanceof IRedstone) $block->onRedstoneUpdate();
			$this->updateAroundRedstone($pos);
			if($block->getId() === Block::OBSERVER) $this->getLevel()->scheduleUpdate($pos, 2);
		}
	}

	public function extend(bool $extend) {
		$this->extend = $extend;
	}

	public function getProgress() : float {
		return $this->progress;
	}

	public function getLastProgress() : float {
		return $this->lastProgress;
	}

	public function getState() : int {
		return $this->state;
	}

	public function getNewState() : int {
		return $this->newState;
	}

	public function isSticky() : bool {
		return $this->sticky == 1;
	}

	private function recalculatePushBlocks() : array {
		$breaks = [];
		$blocks = [];
		$visited = [];

		$max = 12;//活塞能推动的最多的方块

		$block = $this->getBlock();
		$face = $block->getFace();
		$queue = $this->createQueue();
		$queue->add($this->createData($this->getSide($face), 1, $face));

		while (!$queue->isEmpty()) {
			$data = $queue->poll();
			$pos = $data->pos;
			if((int) $pos->x === (int) $this->x && (int) $pos->y === (int) $this->y && (int) $pos->z === (int) $this->z) continue;
			$block = $this->getLevel()->getBlock($pos);
			$hash = Level::blockHash($block->x, $block->y, $block->z);
			if(isset($visited[$hash])) continue;
			$visited[$hash] = true;

			if ($block->getId() == 0) {
				continue;
			}

			if (!$this->canBeMoved($block)) {
				if ($face == $data->face) {
					return [];
				} else {
					continue;
				}
			}

			if ($this->isBreakBlock($block)) {
				if ($face == $data->face) {
					$breaks[] = $block;
				}
				continue;
			}

			$blocks[] = $block;

			if (count($blocks) > $max) {
				return [];
			}

			if ($block->getId() == Block::SLIME_BLOCK) {
				$directions = Facing::ALL;
				for ($i = 0; $i < count($directions); ++$i) {
					$direction = $directions[$i];
					if ($direction == Facing::opposite($data->face)) {
						continue;
					}
					$queue->add($this->createData($pos->getSide($direction), $data->distance + 1, $direction));
				}
			} else {
				$queue->add($this->createData($pos->getSide($face), $data->distance + 1, $face));
			}
		}

		$blocks = array_merge($blocks, $breaks);
		usort($blocks, function($a, $b) {
			$ad = ($this->x - $a->x) * ($this->x - $a->x) + ($this->y - $a->y) * ($this->y - $a->y) + ($this->z - $a->z) * ($this->z - $a->z);
			$bd = ($this->x - $b->x) * ($this->x - $b->x) + ($this->y - $b->y) * ($this->y - $b->y) + ($this->z - $b->z) * ($this->z - $b->z);
			return $bd - $ad;
		});
		return $blocks;
	}

	private function recalculatePullBlocks() : array {
		$breaks = [];
		$blocks = [];
		$visited = [];

		$max = 12;//活塞能推动的最多的方块

		$block = $this->getBlock();
		$face = $block->getFace();
		$queue = $this->createQueue();
		$queue->add($this->createData($this->getSide($face, 2), 1, $face));

		while (!$queue->isEmpty()) {
			$data = $queue->poll();
			$pos = $data->pos;
			if((int) $pos->x === (int) $this->x && (int) $pos->y === (int) $this->y && (int) $pos->z === (int) $this->z) continue;
			$block = $this->getLevel()->getBlock($pos);
			$hash = Level::blockHash($block->x, $block->y, $block->z);
			if(isset($visited[$hash])) continue;
			$visited[$hash] = true;

			if ($block->getId() == 0) {
				continue;
			}

			if (!$this->canBeMoved($block)) {
				if ($face == Facing::opposite($data->face)) {
					return [];
				} else {
					continue;
				}
			}

			if ($this->isBreakBlock($block)) {
				if ($face == Facing::opposite($data->face)) {
					$breaks[] = $block;
				}
				continue;
			}

			$blocks[] = $block;

			if (count($blocks) > $max) {
				return [];
			}

			if ($block->getId() != Block::SLIME_BLOCK) {
				continue;
			}

			$directions = Facing::ALL;
			for ($i = 0; $i < count($directions); ++$i) {
				$direction = $directions[$i];
				if ($direction == Facing::opposite($data->face)) {
					continue;
				}
				$queue->add($this->createData($pos->getSide($direction), $data->distance + 1, $direction));
			}
		}

		$blocks = array_merge($blocks, $breaks);
		usort($blocks, function($a, $b) {
			$ad = ($this->x - $a->x) * ($this->x - $a->x) + ($this->y - $a->y) * ($this->y - $a->y) + ($this->z - $a->z) * ($this->z - $a->z);
			$bd = ($this->x - $b->x) * ($this->x - $b->x) + ($this->y - $b->y) * ($this->y - $b->y) + ($this->z - $b->z) * ($this->z - $b->z);
			return $ad - $bd;
		});
		return $blocks;
	}

	private function createQueue() {
		return new class {
			private $data;

			public function __construct(){
				$this->data = new \SplQueue();
			}

			public function add($object) {
				$this->data->enqueue($object);
			}

			public function poll() {
				return $this->data->dequeue();
			}

			public function isEmpty() : bool {
				return $this->data->isEmpty();
			}
		};
	}

	private function createData(Vector3 $pos, int $distance, int $face) {
		return new class($pos, $distance, $face) {
			public $pos;
			public $distance;
			public $face;

			public function __construct(Vector3 $pos, int $distance, int $face) {
				$this->pos = $pos;
				$this->distance = $distance;
				$this->face = $face;
			}
		};
	}

	private function canBeMoved(Block $block) : bool {
		$id = $block->getId();
		if ($id == Block::PISTON || $id == Block::STICKY_PISTON) {
			$piston = $this->getLevel()->getTile($block);
			return $piston instanceof self && ($piston->getState() === 0 || $piston->getState() === 2);
		}

		$ids = [Block::BEDROCK, Block::PISTON_HEAD, Block::OBSIDIAN, Block::MONSTER_SPAWNER, Block::PORTAL, Block::INVISIBLE_BEDROCK, Block::ENCHANTING_TABLE, Block::END_PORTAL, Block::END_PORTAL_FRAME, Block::ENDER_CHEST, Block::COMMAND_BLOCK, Block::BEACON, Block::REPEATING_COMMAND_BLOCK, Block::CHAIN_COMMAND_BLOCK/*, Block::STRUCTURE_BLOCK*/];
		return array_search($id, $ids, true) === false;
	}

	private function isBreakBlock(Block $block) : bool {
		if ($block instanceof Flowable) {
			return true;
		}

		$ids = [Block::WATER, Block::STILL_WATER, Block::LAVA, Block::STILL_LAVA, Block::LEAVES, Block::BED_BLOCK, Block::COBWEB, Block::FIRE, Block::SIGN_POST, Block::LADDER, Block::WALL_SIGN, Block::LEVER, Block::STONE_PRESSURE_PLATE, Block::WOODEN_PRESSURE_PLATE, Block::STONE_BUTTON, Block::SNOW_LAYER, Block::CACTUS, Block::PUMPKIN, Block::JACK_O_LANTERN, Block::MELON_BLOCK, Block::VINE, Block::WATER_LILY, Block::DRAGON_EGG, Block::COCOA_BLOCK, Block::FLOWER_POT_BLOCK, Block::WOODEN_BUTTON, Block::SKULL_BLOCK, Block::LIGHT_WEIGHTED_PRESSURE_PLATE, Block::HEAVY_WEIGHTED_PRESSURE_PLATE, Block::LEAVES2, Block::ITEM_FRAME_BLOCK, Block::CHORUS_FLOWER, Block::SHULKER_BOX, Block::CHORUS_PLANT];
		return array_search($block->getId(), $ids, true) !== false;
	}

	public function getSpawnCompound(){
		$nbt = new CompoundTag("", [
			new StringTag("id", Tile::PISTON_ARM),
			new IntTag("x", (int) $this->x),
			new IntTag("y", (int) $this->y),
			new IntTag("z", (int) $this->z),
			new FloatTag("Progress", $this->progress),
			new FloatTag("LastProgress", $this->lastProgress),
			new ByteTag("State", $this->state),
			new ByteTag("NewState", $this->newState),
			new ByteTag("Sticky", $this->sticky),
			new ListTag("BreakBlocks", $this->breakBlocks, NBT::TAG_Int),
			new ListTag("AttchedBlocks", $this->attachedBlocks, NBT::TAG_Int)
		]);
		return $nbt;
	}
}
