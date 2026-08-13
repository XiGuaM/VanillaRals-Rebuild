<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\entity\Arrow;
use pocketmine\entity\Entity;
use pocketmine\item\Tool;
use pocketmine\level\Level;
use pocketmine\math\AxisAlignedBB;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use function count;

class WoodenButton extends Button {

	protected $id = self::WOODEN_BUTTON;

	public function getName() : string {
		return "Wooden Button";
	}

	public function getHardness() : float {
		return 0.5;
	}

	public function getToolType() {
		return Tool::TYPE_AXE;
	}

	public function onUpdate($type) {
		if ($type == Level::BLOCK_UPDATE_SCHEDULED) {
			if ($this->getDamage() < 8) {
				return;
			}

			$entities = $this->level->getNearbyEntities($this->bb());
			for ($i = 0; $i < count($entities); ++$i) {
				if ($entities[$i] instanceof Arrow) {
					return;
				}
			}

			$this->setDamage($this->getDamage() - 8);
			$this->level->setBlock($this, $this);
			$this->level->broadcastLevelSoundEvent($this->add(0.5, 0.5, 0.5), LevelSoundEventPacket::SOUND_POWER_OFF);

			$this->updateAroundRedstone($this);
			$this->updateAroundRedstone($this->asVector3()->getSide($this->getFace()));
			return Level::BLOCK_UPDATE_SCHEDULED;
		}
		return false;
	}

	public function onEntityCollide(Entity $entity) {
		if (!($entity instanceof Arrow)) {
			return;
		}

		if (!$this->isPowerSource()) {
			$this->setDamage($this->getDamage() + 8);
			$this->level->setBlock($this, $this);
			$this->level->broadcastLevelSoundEvent($this->add(0.5, 0.5, 0.5), LevelSoundEventPacket::SOUND_POWER_ON);
			$this->updateAroundRedstone($this);
			$this->updateAroundRedstone($this->asVector3()->getSide($this->getFace()));
		}

		$this->level->scheduleUpdate($this, 1);
	}

	public function hasEntityCollision() : bool {
		return true;
	}

	public function getBoundingBox()  {
		return null;
	}

	public function getCollisionBoxes() : array {
		return [];
	}

	protected function bb() : AxisAlignedBB {
		return new AxisAlignedBB(
			$this->x,
			$this->y,
			$this->z,
			$this->x + 1,
			$this->y + 1,
			$this->z + 1
		);
	}

	public function getActivateTime() : int {
		return 30;
	}
}
