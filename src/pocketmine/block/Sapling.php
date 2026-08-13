<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\level\generator\object\tree\AcaciaTree;
use pocketmine\level\generator\object\tree\BirchTree;
use pocketmine\level\generator\object\tree\DarkOakTree;
use pocketmine\level\generator\object\tree\GenericTree;
use pocketmine\level\generator\object\tree\JungleTree;
use pocketmine\level\generator\object\tree\SpruceTree;
use pocketmine\level\Level;
use pocketmine\Player;
use pocketmine\utils\Random;
use function mt_rand;

class Sapling extends Flowable {
	const OAK = 0;
	const SPRUCE = 1;
	const BIRCH = 2;
	const JUNGLE = 3;
	const ACACIA = 4;
	const DARK_OAK = 5;

	protected $id = self::SAPLING;

	/**
	 * Sapling constructor.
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
		static $names = [
			0 => "Oak Sapling",
			1 => "Spruce Sapling",
			2 => "Birch Sapling",
			3 => "Jungle Sapling",
			4 => "Acacia Sapling",
			5 => "Dark Oak Sapling"
		];
		return $names[$this->meta & 0x07];
	}

	/**
	 * 根据树苗类型获取对应的树对象
	 */
	private function getTreeObject(Random $random) : ?GenericTree{
		return match ($this->meta & 0x07) {
			self::OAK => new GenericTree($random),
			self::SPRUCE => new SpruceTree($random),
			self::BIRCH => new BirchTree($random),
			self::JUNGLE => new JungleTree($random),
			self::ACACIA => new AcaciaTree($random),
			self::DARK_OAK => new DarkOakTree($random),
			default => null,
		};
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
		$down = $this->getSide(0);
		if($down->getId() === self::GRASS || $down->getId() === self::DIRT || $down->getId() === self::FARMLAND || $down->getId() === self::PODZOL){
			$this->getLevel()->setBlock($block, $this, true, true);

			return true;
		}

		return false;
	}

	/**
	 * @return bool
	 */
	public function onActivate(Item $item, Player $player = null){
		if($item->getId() === Item::DYE && $item->getDamage() === 0x0F){ //Bonemeal
			$random = new Random(mt_rand());
			$tree = $this->getTreeObject($random);
			if($tree !== null){
				$this->getLevel()->setBlock(Block::get(0), $this);
				$tree->generate($this->getLevel(), $random, $this->x, $this->y, $this->z);
				if(($player->gamemode & 0x01) === 0){
					$item->count--;
				}
			}
			return true;
		}

		return false;
	}

	/**
	 * @param int $type
	 *
	 * @return bool|int
	 */
	public function onUpdate($type){
		if($type === Level::BLOCK_UPDATE_NORMAL){
			if($this->getSide(0)->isTransparent() === true){
				$this->getLevel()->useBreakOn($this);
				return Level::BLOCK_UPDATE_NORMAL;
			}
		}elseif($type === Level::BLOCK_UPDATE_RANDOM){ //Growth
			if(mt_rand(1, 7) === 1){
				if(($this->meta & 0x08) === 0x08){
					$random = new Random(mt_rand());
					$tree = $this->getTreeObject($random);
					if($tree !== null){
						$this->getLevel()->setBlock(Block::get(0), $this);
						$tree->generate($this->getLevel(), $random, $this->x, $this->y, $this->z);
					}
				}else{
					$this->meta |= 0x08;
					$this->getLevel()->setBlock($this, $this, true);
					return Level::BLOCK_UPDATE_RANDOM;
				}
			}else{
				return Level::BLOCK_UPDATE_RANDOM;
			}
		}

		return false;
	}

	public function getDrops(Item $item) : array{
		return [
			[$this->id, $this->meta & 0x07, 1],
		];
	}
}
