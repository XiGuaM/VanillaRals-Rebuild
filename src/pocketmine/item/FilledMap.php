<?php

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\maps\MapData;
use pocketmine\maps\MapManager;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\Player;

class FilledMap extends Item {
	public const TAG_MAP_IS_SCALING = "map_is_scaling"; // TAG_Byte
	public const TAG_MAP_SCALE = "map_scale"; // TAG_Byte
	public const TAG_MAP_UUID = "map_uuid"; // TAG_String
	public const TAG_MAP_DISPLAY_PLAYERS = "map_display_players"; // TAG_Byte
	public const TAG_MAP_NAME_INDEX = "map_name_index"; // TAG_Int
	public const TAG_MAP_IS_INIT = "map_is_init"; // TAG_Byte

	public function __construct($meta = 0, $count = 1) {
		parent::__construct(self::FILLED_MAP, $meta, $count, "Filled Map");
	}

	public function getMapData() : ?MapData{
		return MapManager::getMapDataById($this->getMapId());
	}

	public function onUpdate(Player $player) : void{
		if($this->isMapInit()){
			if($data = $this->getMapData()){
				$data->renderMap($player);

				$data->updateVisiblePlayers($player, $this);
				
				if($pk = $data->getMapInfo($player)->getPacket($data)){
					$player->dataPacket($pk);
				}
			}
		}
	}

	public function initMap(Player $player, int $scale) : void{
	    $this->setNamedTag(new CompoundTag("", [new StringTag(self::TAG_MAP_UUID, (string)($id = MapManager::getNextId()))]));
		$this->setMapInit(true);
		$this->setMapNameIndex($id + 1);

		$data = new MapData($id);
		$data->setScale($scale);
		$data->setDimension($player->level->getDimension());
		$data->calculateMapCenter($player->getFloorX(), $player->getFloorZ());

		$data->onMapCrated($player);

		MapManager::setMapData($data);
	}

	/**
	 * @return int
	 */
	public function getMaxStackSize() : int{
		return 1;
	}

	public function setMapId(int $mapId) : void{
		$this->setNamedTagEntry(new StringTag(self::TAG_MAP_UUID, (string) $mapId));
	}

	public function getMapId() : int{
		return (int) $this->getNamedTag()->getString(self::TAG_MAP_UUID, 0, true);
	}

	public function setMapNameIndex(int $nameIndex) : void{
		$this->setNamedTagEntry(new IntTag(self::TAG_MAP_NAME_INDEX, $nameIndex));
	}

	public function getMapNameIndex() : int{
		return $this->getNamedTag()->getInt(self::TAG_MAP_NAME_INDEX, 0, true);
	}

	public function setMapDisplayPlayers(bool $value) : void{
		$this->setNamedTagEntry(new ByteTag(self::TAG_MAP_DISPLAY_PLAYERS, intval($value)));
	}

	public function isMapDisplayPlayers() : bool{
		return boolval($this->getNamedTag()->getByte(self::TAG_MAP_DISPLAY_PLAYERS, 0, true));
	}

	public function setMapInit(bool $value) : void{
		$this->setNamedTagEntry(new ByteTag(self::TAG_MAP_IS_INIT, intval($value)));
	}

	public function isMapInit() : bool{
		return boolval($this->getNamedTag()->getByte(self::TAG_MAP_IS_INIT, 0, true));
	}
}
