<?php

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\block\Block;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;

class MovingBlock extends Spawnable {

	private $piston;
	private $movingBlockId;
	private $movingBlockData;
	private $movingEntity; // 应该是 CompoundTag 或 null

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);

		$this->piston = new Vector3(0, -1, 0);
		if(isset($this->namedtag->pistonPosX)){
			$this->piston->x = $this->namedtag->pistonPosX->getValue();
		}
		if(isset($this->namedtag->pistonPosY)){
			$this->piston->y = $this->namedtag->pistonPosY->getValue();
		}
		if(isset($this->namedtag->pistonPosZ)){
			$this->piston->z = $this->namedtag->pistonPosZ->getValue();
		}

		if(isset($this->namedtag->movingBlockId)){
			$this->movingBlockId = $this->namedtag->movingBlockId->getValue();
		}
		if(isset($this->namedtag->movingBlockData)){
			$this->movingBlockData = $this->namedtag->movingBlockData->getValue();
		}

		if(isset($this->namedtag->movingEntity) && $this->namedtag->movingEntity instanceof CompoundTag){
			$this->movingEntity = $this->namedtag->movingEntity;
		} else {
			$this->movingEntity = null;
		}
	}

	public function saveNBT(){
		parent::saveNBT();

		$this->namedtag->pistonPosX = new IntTag("pistonPosX", $this->piston->x);
		$this->namedtag->pistonPosY = new IntTag("pistonPosY", $this->piston->y);
		$this->namedtag->pistonPosZ = new IntTag("pistonPosZ", $this->piston->z);
		$this->namedtag->movingBlockId = new IntTag("movingBlockId", $this->movingBlockId);
		$this->namedtag->movingBlockData = new ByteTag("movingBlockData", $this->movingBlockData);

		if(isset($this->movingEntity) && $this->movingEntity instanceof CompoundTag){
			$this->movingEntity->x = new IntTag("x", $this->x);
			$this->movingEntity->y = new IntTag("y", $this->y);
			$this->movingEntity->z = new IntTag("z", $this->z);
			$this->namedtag->movingEntity = $this->movingEntity;
		}
	}

	public function setData(Block $piston, Block $sourceBlock, ?Tile $tile) {
		$this->piston->x = $piston->x;
		$this->piston->y = $piston->y;
		$this->piston->z = $piston->z;

		$this->movingBlockId = $sourceBlock->getId();
		$this->movingBlockData = $sourceBlock->getDamage();

		if ($tile != null) {
			$tag = clone $tile->namedtag;
			$tag->setName("movingEntity");
			$tag->x = new IntTag("x", $this->x);
			$tag->y = new IntTag("y", $this->y);
			$tag->z = new IntTag("z", $this->z);
			$this->movingEntity = $tag;
			$tile->close();
		} else {
			$this->movingEntity = null;
		}

		$this->onChanged();
	}

	public function setBlock(bool $notify = true) {
		$level = $this->getLevel();
		$position = new Vector3($this->x, $this->y, $this->z);
		$movedEntity = $this->movingEntity;
		$movedBlockId = $this->movingBlockId;
		$movedBlockData = $this->movingBlockData;
		$this->close();
		$level->setBlock($position, Block::get($movedBlockId, $movedBlockData), true, false);
		if ($movedEntity instanceof CompoundTag && isset($movedEntity->id)) {
			Tile::createTile($movedEntity->id->getValue(), $level, $movedEntity);
		}
		if($notify){
			$level->getBlock($position)->onUpdate(Level::BLOCK_UPDATE_NORMAL);
			$level->updateAround($position);
			if($movedBlockId === Block::OBSERVER) $level->scheduleUpdate($position, 2);
		}
	}

	public function getSpawnCompound(){
		$nbt = new CompoundTag("", [
			new StringTag("id", Tile::MOVING_BLOCK),
			new IntTag("x", (int) $this->x),
			new IntTag("y", (int) $this->y),
			new IntTag("z", (int) $this->z),
			new IntTag("pistonPosX", $this->piston->x ?? 0),
			new IntTag("pistonPosY", $this->piston->y ?? -1),
			new IntTag("pistonPosZ", $this->piston->z ?? 0),
			new IntTag("movingBlockId", $this->movingBlockId),
			new ByteTag("movingBlockData", $this->movingBlockData)
		]);

		if(isset($this->movingEntity) && $this->movingEntity instanceof CompoundTag){
			$nbt->movingEntity = $this->movingEntity;
		}

		return $nbt;
	}

	public function __destruct(){
		$this->movingEntity = null;
		parent::__destruct();
	}
}
