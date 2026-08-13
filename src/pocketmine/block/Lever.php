<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\LevelEventPacket;
use pocketmine\Player;

class Lever extends Transparent implements IRedstone {
	use RedstoneTrait;

	protected $id = self::LEVER;

	/**
	 * Lever constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	public function canBeActivated() : bool{
		return true;
	}

	public function getName() : string{
		return "Lever";
	}

	/**
	 * @param int $type
	 *
	 * @return bool|int
	 */
	public function onUpdate($type){
		if($type === Level::BLOCK_UPDATE_NORMAL){
			$block = $this->getSide($this->getFace());
			if(!$block->isSolid() || $block->isTransparent()){
				$this->level->useBreakOn($this);
				return Level::BLOCK_UPDATE_NORMAL;
			}
		}
		return false;
	}

	/**
	 * @param int   $face
	 * @param float $fx
	 * @param float $fy
	 * @param float $fz
	 *
	 * @return bool
	 */
	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		if(!$target->isSolid()){
			return false;
		}

		if($face === Vector3::SIDE_DOWN){
			$this->meta = 0;
		}else{
			$this->meta = 6 - $face;
		}

		if($player !== null){
			if(($player->getDirection() & 0x01) === 0){
				if($face === Vector3::SIDE_UP){
					$this->meta = 6;
				}
			}else{
				if($face === Vector3::SIDE_DOWN){
					$this->meta = 7;
				}
			}
		}

		$this->level->setBlock($block, $this, true, true);
		$this->updateAroundRedstone($this);
		$this->updateAroundRedstone($this->asVector3()->getSide($this->getFace()));
		return true;
	}

	/**
	 * @return bool
	 */
	public function onActivate(Item $item, Player $player = null){
		if (!$this->isPowerSource()) {
			$this->setDamage($this->getDamage() + 8);
			$this->level->broadcastLevelEvent($this, LevelEventPacket::EVENT_REDSTONE_TRIGGER, 500);
		} else {
			$this->setDamage($this->getDamage() - 8);
			$this->level->broadcastLevelEvent($this, LevelEventPacket::EVENT_REDSTONE_TRIGGER, 600);
		}

		$this->level->setBlock($this, $this, true, false);
		$this->updateAroundRedstone($this);
		$this->updateAroundRedstone($this->asVector3()->getSide($this->getFace()));
		return true;
	}

	/**
	 * @return mixed|void
	 */
	public function onBreak(Item $item) {
		$this->getLevel()->setBlock($this, Block::get(Block::AIR));
		$this->updateAroundRedstone($this);
		$this->updateAroundRedstone($this->asVector3()->getSide($this->getFace()));
		return true;
	}

	/**
	 * @return bool
	 */
	public function isActivated(Block $from = null){
		return (($this->meta & 0x08) === 0x08);
	}

	/**
	 * @return float
	 */
	public function getHardness(){
		return 0.5;
	}

	/**
	 * @return float
	 */
	public function getResistance(){
		return 2.5;
	}

	public function getDrops(Item $item) : array{
		return [
			[$this->id, 0, 1],
		];
	}

	public function isSolid() : bool {
		return false;
	}

	public function canPassThrough() : bool {
		return true;
	}

	public function getFace() : int {
		$faces = [
			0 => Vector3::SIDE_UP,
			1 => Vector3::SIDE_WEST,
			2 => Vector3::SIDE_EAST,
			3 => Vector3::SIDE_NORTH,
			4 => Vector3::SIDE_SOUTH,
			5 => Vector3::SIDE_DOWN,
			6 => Vector3::SIDE_DOWN,
			7 => Vector3::SIDE_UP
		];
		return $faces[$this->getDamage() & 0x07];
	}

	public function getStrongPower(int $face) : int {
		if (!$this->isPowerSource()) {
			return 0;
		}
		if ($face == Facing::opposite($this->getFace())) {
			return 15;
		}
		return 0;
	}

	public function getWeakPower(int $face) : int {
		return $this->isPowerSource() ? 15 : 0;
	}

	public function isPowerSource() : bool {
		return $this->getDamage() >= 8;
	}

	public function onRedstoneUpdate() {
	}
}
