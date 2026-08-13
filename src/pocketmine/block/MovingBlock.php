<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\Player;
use pocketmine\tile\MovingBlock as TileMovingBlock;
use pocketmine\tile\Tile;

class MovingBlock extends Transparent {

	protected $id = self::BLOCK_MOVED_BY_PISTON;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string {
		return "Moving Block";
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$this->getLevel()->setBlock($this, $this, true, true);
		$this->getBlockEntity();
		return true;
	}

	public function getBlockEntity() {
		$tile = $this->getLevel()->getTile($this);
		$moving = null;
		if($tile instanceof TileMovingBlock){
			$moving = $tile;
		}else{
			$nbt = new CompoundTag("", [
				new StringTag("id", Tile::MOVING_BLOCK),
				new IntTag("x", $this->x),
				new IntTag("y", $this->y),
				new IntTag("z", $this->z)
			]);
			$moving = Tile::createTile(Tile::MOVING_BLOCK, $this->getLevel(), $nbt);
		}
		return $moving;
	}

	public function setData(Block $piston, Block $sourceBlock, ?Tile $tile) : bool {
		$moving = $this->getBlockEntity();
		if(!$moving instanceof TileMovingBlock) return false;
		$moving->setData($piston, $sourceBlock, $tile);
		return true;
	}

	public function setMovedBlock(bool $notify = true) : bool {
		$tile = $this->getLevel()->getTile($this);
		if(!$tile instanceof TileMovingBlock) return false;
		$tile->setBlock($notify);
		return true;
	}
}
