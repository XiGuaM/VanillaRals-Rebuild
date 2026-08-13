<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\entity\Entity;
use pocketmine\item\Item;
use pocketmine\item\Shears;
use pocketmine\item\Tool;
use pocketmine\level\Level;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Facing;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\Player;
use function count;

class Tripwire extends Transparent {

	protected $id = self::TRIPWIRE;

	/**
	 * Tripwire constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "Tripwire";
	}

	/**
	 * @return int
	 */
	public function getToolType(){
		return Tool::TYPE_SHEARS;
	}

	/**
	 * @return int
	 */
	public function getHardness(){
		return 0;
	}

	/**
	 * @return int
	 */
	public function getResistance(){
		return 0;
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$this->setDamage(2);
		$this->getLevel()->setBlock($this, $this, true, true);

		$directions = [Facing::NORTH, Facing::WEST];
		for ($i = 0; $i < count($directions); ++$i) {
			$face = $directions[$i];
			$blocks = [$this];
			$block = $this;
			$hook = null;
			for ($j = 0; $j <= 40; ++$j) {
				$block = $block->getSide($face);
				if ($block instanceof Tripwire) {
					$blocks[] = $block;
					continue;
				}
				if (!($block instanceof TripwireHook)) {
					break;
				}
				if ($face != Facing::opposite($block->getFace())) {
					break;
				}

				if ($hook == null) {
					$hook = $block;
					$block = $this;
					$face = Facing::opposite($face);
				} else {
					$level = $this->getLevel();
					$pk = new LevelSoundEventPacket();
					$pk->sound = LevelSoundEventPacket::SOUND_ATTACH;

					$block->setDamage($block->getDamage() ^ 4);
					$level->setBlock($block, $block);
					$pk->position = $block->add(0.5, 0.1, 0.5);
					$level->addChunkPacket($pk->position->getFloorX() >> 4, $pk->position->getFloorZ() >> 4, $pk);

					$hook->setDamage($hook->getDamage() ^ 4);
					$level->setBlock($hook, $hook);
					$pk->position = $hook->add(0.5, 0.1, 0.5);
					$level->addChunkPacket($pk->position->getFloorX() >> 4, $pk->position->getFloorZ() >> 4, $pk);

					for ($k = 0; $k < count($blocks); ++$k) {
						$block = $blocks[$k];
						if ($block->getDamage() == 5) {
							continue;
						}
						$block->setDamage(4);
						$level->setBlock($block, $block);
					}
					break;
				}
			}
		}
		return true;
	}

	public function onBreak(Item $item) {
		if ($this->getDamage() != 5 && $this->getDamage() != 4) {
			$this->getLevel()->setBlock($this, Block::get(Block::AIR));
			return true;
		}

		$directions = [Facing::NORTH, Facing::WEST];
		for ($i = 0; $i < count($directions); ++$i) {
			$face = $directions[$i];
			$blocks = [$this];
			$block = $this;
			$hook = null;
			for ($j = 0; $j <= 40; ++$j) {
				$block = $block->getSide($face);
				if ($block instanceof Tripwire) {
					$blocks[] = $block;
					continue;
				}
				if (!($block instanceof TripwireHook)) {
					break;
				}
				if ($face != Facing::opposite($block->getFace())) {
					break;
				}

				if ($hook == null) {
					$hook = $block;
					$block = $this;
					$face = Facing::opposite($face);
				} else {
					$level = $this->getLevel();

					if ($item instanceof Shears) {
						if ($block->getDamage() >= 8) {
							$pk = new LevelSoundEventPacket();
							$pk->sound = LevelSoundEventPacket::SOUND_POWER_OFF;
							$pk->position = $block->add(0.5, 0.1, 0.5);
							$level->addChunkPacket($pk->position->getFloorX() >> 4, $pk->position->getFloorZ() >> 4, $pk);
							$pk->position = $hook->add(0.5, 0.1, 0.5);
							$level->addChunkPacket($pk->position->getFloorX() >> 4, $pk->position->getFloorZ() >> 4, $pk);
						}

						$block->setDamage($block->getDamage() % 4);
						$level->setBlock($block, $block);
						$block->updateAroundRedstone($block);
						$block->updateAroundRedstone($block->asVector3()->getSide(Facing::opposite($block->getFace())));
						$level->scheduleUpdate($block, 10);

						$hook->setDamage($hook->getDamage() % 4);
						$level->setBlock($hook, $hook);
						$hook->updateAroundRedstone($hook);
						$hook->updateAroundRedstone($hook->asVector3()->getSide(Facing::opposite($hook->getFace())));
						$level->scheduleUpdate($hook, 10);

						for ($k = 0; $k < count($blocks); ++$k) {
							$block = $blocks[$k];
							$block->setDamage(0);
							$level->setBlock($block, $block);
						}
						break;
					}

					if ($block->getDamage() < 8) {
						$pk = new LevelSoundEventPacket();
						$pk->sound = LevelSoundEventPacket::SOUND_ATTACH;
						$pk->position = $block->add(0.5, 0.1, 0.5);
						$level->addChunkPacket($pk->position->getFloorX() >> 4, $pk->position->getFloorZ() >> 4, $pk);
						$pk->position = $hook->add(0.5, 0.1, 0.5);
						$level->addChunkPacket($pk->position->getFloorX() >> 4, $pk->position->getFloorZ() >> 4, $pk);
					}

					$block->setDamage($block->getDamage() % 4 + 12);
					$level->setBlock($block, $block);
					$block->updateAroundRedstone($block);
					$block->updateAroundRedstone($block->asVector3()->getSide(Facing::opposite($block->getFace())));
					$level->scheduleUpdate($block, 10);

					$hook->setDamage($hook->getDamage() % 4 + 12);
					$level->setBlock($hook, $hook);
					$hook->updateAroundRedstone($hook);
					$hook->updateAroundRedstone($hook->asVector3()->getSide(Facing::opposite($hook->getFace())));
					$level->scheduleUpdate($hook, 10);

					for ($k = 0; $k < count($blocks); ++$k) {
						$block = $blocks[$k];
						$block->setDamage(0);
						$level->setBlock($block, $block);
					}
					break;
				}
			}
		}
		$this->getLevel()->setBlock($this, Block::get(Block::AIR));
		return true;
	}

	public function onUpdate($type) {
		if ($type == Level::BLOCK_UPDATE_SCHEDULED) {
			if ($this->getDamage() != 5) {
				return false;
			}

			$entities = $this->getLevel()->getNearbyEntities($this->bb());
			if (count($entities) > 0) {
				return false;
			}

			$directions = [Facing::NORTH, Facing::WEST];
			for ($i = 0; $i < count($directions); ++$i) {
				$face = $directions[$i];
				$blocks = [$this];
				$block = $this;
				$hook = null;
				for ($j = 0; $j <= 40; ++$j) {
					$block = $block->getSide($face);
					if ($block instanceof Tripwire) {
						$entities = $this->getLevel()->getNearbyEntities($block->bb());
						if (count($entities) > 0) {
							return false;
						}
						$blocks[] = $block;
						continue;
					}
					if (!($block instanceof TripwireHook)) {
						break;
					}
					if ($face != Facing::opposite($block->getFace())) {
						break;
					}

					if ($hook == null) {
						$hook = $block;
						$block = $this;
						$face = Facing::opposite($face);
					} else {
						$level = $this->getLevel();
						$pk = new LevelSoundEventPacket();
						$pk->sound = LevelSoundEventPacket::SOUND_POWER_OFF;

						$block->setDamage($block->getDamage() % 4 + 4);
						$level->setBlock($block, $block);
						$block->updateAroundRedstone($block);
						$block->updateAroundRedstone($block->asVector3()->getSide(Facing::opposite($block->getFace())));
						$pk->position = $block->add(0.5, 0.1, 0.5);
						$level->addChunkPacket($pk->position->getFloorX() >> 4, $pk->position->getFloorZ() >> 4, $pk);

						$hook->setDamage($hook->getDamage() % 4 + 4);
						$level->setBlock($hook, $hook);
						$hook->updateAroundRedstone($hook);
						$hook->updateAroundRedstone($hook->asVector3()->getSide(Facing::opposite($hook->getFace())));
						$pk->position = $hook->add(0.5, 0.1, 0.5);
						$level->addChunkPacket($pk->position->getFloorX() >> 4, $pk->position->getFloorZ() >> 4, $pk);

						for ($k = 0; $k < count($blocks); ++$k) {
							$block = $blocks[$k];
							$block->setDamage(4);
							$level->setBlock($block, $block);
						}
						break;
					}
				}
			}
			return Level::BLOCK_UPDATE_SCHEDULED;
		}
		return false;
	}

	protected function bb() : AxisAlignedBB {
		return new AxisAlignedBB(
			$this->x,
			$this->y,
			$this->z,
			$this->x + 1,
			$this->y + 0.09375,
			$this->z + 1
		);
	}

	public function onEntityCollide(Entity $entity) {
		$this->getLevel()->scheduleUpdate($this, 10);

		if ($this->getDamage() != 4) {
			return;
		}

		$directions = [Facing::NORTH, Facing::WEST];
		for ($i = 0; $i < count($directions); ++$i) {
			$face = $directions[$i];
			$blocks = [$this];
			$block = $this;
			$hook = null;
			for ($j = 0; $j <= 40; ++$j) {
				$block = $block->getSide($face);
				if ($block instanceof Tripwire) {
					$blocks[] = $block;
					continue;
				}
				if (!($block instanceof TripwireHook)) {
					break;
				}
				if ($face != Facing::opposite($block->getFace())) {
					break;
				}

				if ($hook == null) {
					$hook = $block;
					$block = $this;
					$face = Facing::opposite($face);
				} else {
					$level = $this->getLevel();
					$pk = new LevelSoundEventPacket();
					$pk->sound = LevelSoundEventPacket::SOUND_POWER_ON;

					$block->setDamage($block->getDamage() % 4 + 12);
					$level->setBlock($block, $block);
					$block->updateAroundRedstone($block);
					$block->updateAroundRedstone($block->asVector3()->getSide(Facing::opposite($block->getFace())));
					$pk->position = $block->add(0.5, 0.1, 0.5);
					$level->addChunkPacket($pk->position->getFloorX() >> 4, $pk->position->getFloorZ() >> 4, $pk);

					$hook->setDamage($hook->getDamage() % 4 + 12);
					$level->setBlock($hook, $hook);
					$hook->updateAroundRedstone($hook);
					$hook->updateAroundRedstone($hook->asVector3()->getSide(Facing::opposite($hook->getFace())));
					$pk->position = $hook->add(0.5, 0.1, 0.5);
					$level->addChunkPacket($pk->position->getFloorX() >> 4, $pk->position->getFloorZ() >> 4, $pk);

					for ($k = 0; $k < count($blocks); ++$k) {
						$block = $blocks[$k];
						$block->setDamage(5);
						$level->setBlock($block, $block);
					}
					break;
				}
			}
		}
	}

	public function hasEntityCollision() : bool {
		return true;
	}
}
