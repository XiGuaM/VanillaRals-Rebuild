<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\item\Tool;
use pocketmine\level\sound\NoteblockSound;
use pocketmine\math\Facing;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\Player;
use pocketmine\tile\Tile;

class Noteblock extends Solid implements IRedstone {
	use RedstoneTrait;

	protected $id = self::NOTEBLOCK;

	/**
	 * Noteblock constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	/**
	 * @return float
	 */
	public function getHardness(){
		return 0.8;
	}

	/**
	 * @return int
	 */
	public function getResistance(){
		return 4;
	}

	/**
	 * @return int
	 */
	public function getToolType(){
		return Tool::TYPE_AXE;
	}

	public function canBeActivated() : bool{
		return true;
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$this->level->setBlock($this, $this);
		$this->createTile($item);
		return true;
	}

	protected function createTile(Item $item){
		$nbt = new CompoundTag("", [
			new StringTag("id", Tile::MUSIC),
			new IntTag("x", $this->x),
			new IntTag("y", $this->y),
			new IntTag("z", $this->z)
		]);

		if($item->hasCustomName()){
			$nbt->CustomName = new StringTag("CustomName", $item->getCustomName());
		}

		if($item->hasCustomBlockData()){
			foreach($item->getCustomBlockData() as $key => $v){
				$nbt->{$key} = $v;
			}
		}

		return Tile::createTile(Tile::MUSIC, $this->getLevel(), $nbt);
	}

	/**
	 * @return bool
	 */
	public function onActivate(Item $item, Player $player = null){
		if ($this->getSide(Facing::UP)->getId() != 0) {
			return true;
		}
		if($player instanceof Player){
			$tile = $this->getLevel()->getTile($this);
			$tile->addPitch();
			$this->playSound();
		}
		return true;
	}

	public function playSound() {
		$tile = $this->getLevel()->getTile($this);
		$pitch = $tile->getPitch();
		$sound = $tile->getSound();
		$this->getLevel()->addSound(new NoteblockSound($this, $sound, $pitch));
	}

	public function getName() : string{
		return "Noteblock";
	}

	public function getStrongPower(int $face) : int {
		return 0;
	}

	public function getWeakPower(int $face) : int {
		return 0;
	}

	public function isPowerSource() : bool {
		return false;
	}

	public function onRedstoneUpdate() {
		$tile = $this->getLevel()->getTile($this);
		if ($this->isBlockPowered($this->asVector3()) && !$tile->isPowered()) {
			$tile->setPowered(true);
			$this->playSound();
		} elseif (!$this->isBlockPowered($this->asVector3()) && $tile->isPowered()) {
			$tile->setPowered(false);
		}
	}
}
