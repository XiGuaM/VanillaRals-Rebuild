<?php

declare(strict_types=1);

namespace pocketmine\maps;

use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\Server;

class MapManager{

	/** @var MapData[] */
	protected static $maps = [];
	/** @var int */
	protected static $mapIdCounter = 0;

	private function __construct(){
		// NOOP
	}

	public static function setMapData(MapData $map) : void{
		self::$maps[$map->getId()] = $map;
	}

	public static function unsetMapData(int $mapId) : void{
		unset(self::$maps[$mapId]);
	}

	public static function getMapDataById(int $id) : ?MapData{
		if(!isset(self::$maps[$id])){
			self::loadMapData($id);
		}
		return self::$maps[$id] ?? null;
	}

	public static function getNextId() : int{
		return self::$mapIdCounter++;
	}

	public static function loadIdCounts() : void{
		@mkdir($path = Server::getInstance()->getDataPath() . "maps/", 0777);
		$nbt = new NBT();

		if(is_file($path . "idcounts.dat")){
			/** @var CompoundTag $data */
			$nbt->read(file_get_contents($path . "idcounts.dat"));
			self::$mapIdCounter = $nbt->getData()->getInt("map", 0);
		}
	}

	public static function loadMapData(int $id) : void{
		@mkdir($path = Server::getInstance()->getDataPath() . "maps/");
		$nbt = new NBT(NBT::BIG_ENDIAN);

		if(is_file($fp = $path . "map_" . strval($id) . ".dat")){
			/** @var CompoundTag $data */
			$nbt->readCompressed(file_get_contents($fp));
			$mp = new MapData($id);
			$mp->readSaveData($nbt->getData());

			self::setMapData($mp);
		}
	}

	public static function saveMaps() : void{
		@mkdir($path = Server::getInstance()->getDataPath() . "maps/", 0777);
		$nbt = new NBT();

		$idcounts = new CompoundTag();
		$idcounts->setInt("map", self::$mapIdCounter);
        $nbt->setData($idcounts);

		file_put_contents($path . "idcounts.dat", $nbt->write());
		$nbt = new NBT(NBT::BIG_ENDIAN);

		foreach(self::$maps as $data){
			if(!$data->isVirtual() and $data->isDirty()){
				$tag = new CompoundTag("data");
				$data->writeSaveData($tag);
				$nbt->setData($tag);

				file_put_contents($path . "map_" . strval($data->getId()) . ".dat", $nbt->writeCompressed());
			}
		}
	}

	public static function resetMaps() : void{
		self::$maps = [];
	}
}