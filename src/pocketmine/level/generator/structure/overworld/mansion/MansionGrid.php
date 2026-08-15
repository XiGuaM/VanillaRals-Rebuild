<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\mansion;

use pocketmine\utils\Random;

final class MansionGrid{
	public const CORRIDOR = 1;
	public const ROOM = 2;
	public const START = 3;
	public const BLOCKED = 5;
	public const ROOM_1X1 = 0x10000;
	public const ROOM_1X2 = 0x20000;
	public const ROOM_2X2 = 0x40000;
	public const ROOM_ORIGIN = 0x100000;
	public const ROOM_DOOR = 0x200000;
	public const ROOM_STAIRS = 0x400000;
	public const ROOM_CORRIDOR = 0x800000;

	private Random $random;
	private MansionSimpleGrid $baseGrid;
	private MansionSimpleGrid $thirdFloorGrid;
	private array $floorRooms;
	private int $entranceX = 7;
	private int $entranceY = 4;

	public function __construct(Random $random){
		$this->random = $random;
		$this->baseGrid = new MansionSimpleGrid(11, 11, self::BLOCKED);
		$this->baseGrid->fill(7, 4, 8, 5, self::START);
		$this->baseGrid->fill(6, 4, 6, 5, self::ROOM);
		$this->baseGrid->fill(9, 2, 10, 7, self::BLOCKED);
		$this->baseGrid->fill(8, 2, 8, 3, self::CORRIDOR);
		$this->baseGrid->fill(8, 6, 8, 7, self::CORRIDOR);
		$this->baseGrid->set(6, 3, self::CORRIDOR);
		$this->baseGrid->set(6, 6, self::CORRIDOR);
		$this->baseGrid->fill(0, 0, 11, 1, self::BLOCKED);
		$this->baseGrid->fill(0, 9, 11, 11, self::BLOCKED);
		$this->recursiveCorridor($this->baseGrid, 7, 2, MansionDirection::WEST, 6);
		$this->recursiveCorridor($this->baseGrid, 7, 7, MansionDirection::WEST, 6);
		$this->recursiveCorridor($this->baseGrid, 5, 3, MansionDirection::WEST, 3);
		$this->recursiveCorridor($this->baseGrid, 5, 6, MansionDirection::WEST, 3);
		while($this->cleanEdges($this->baseGrid)){}
		$this->floorRooms = [new MansionSimpleGrid(11, 11, self::BLOCKED), new MansionSimpleGrid(11, 11, self::BLOCKED), new MansionSimpleGrid(11, 11, self::BLOCKED)];
		$this->identifyRooms($this->baseGrid, $this->floorRooms[0]);
		$this->identifyRooms($this->baseGrid, $this->floorRooms[1]);
		$this->floorRooms[0]->fill(8, 4, 8, 5, self::ROOM_CORRIDOR);
		$this->floorRooms[1]->fill(8, 4, 8, 5, self::ROOM_CORRIDOR);
		$this->thirdFloorGrid = new MansionSimpleGrid(11, 11, self::BLOCKED);
		$this->setupThirdFloor();
		$this->identifyRooms($this->thirdFloorGrid, $this->floorRooms[2]);
	}

	public function getBaseGrid() : MansionSimpleGrid{ return $this->baseGrid; }
	public function getThirdFloorGrid() : MansionSimpleGrid{ return $this->thirdFloorGrid; }
	public function getFloorRooms(int $floor) : MansionSimpleGrid{ return $this->floorRooms[$floor]; }
	public function getEntranceX() : int{ return $this->entranceX; }
	public function getEntranceY() : int{ return $this->entranceY; }

	public static function isHouse(MansionSimpleGrid $grid, int $x, int $z) : bool{
		return in_array($grid->get($x, $z), [self::CORRIDOR, self::ROOM, self::START, 4], true);
	}

	public function isRoomId(int $x, int $z, int $floor, int $roomId) : bool{
		return ($this->floorRooms[$floor]->get($x, $z) & 0xffff) === $roomId;
	}

	public function get1x2RoomDirection(int $x, int $z, int $floor, int $roomId) : ?int{
		foreach(MansionDirection::HORIZONTAL as $direction){
			[$dx, $dz] = MansionDirection::offset($direction);
			if($this->isRoomId($x + $dx, $z + $dz, $floor, $roomId)) return $direction;
		}
		return null;
	}

	private function recursiveCorridor(MansionSimpleGrid $grid, int $x, int $z, int $direction, int $depth) : void{
		if($depth <= 0) return;
		$grid->set($x, $z, self::CORRIDOR);
		[$dx, $dz] = MansionDirection::offset($direction);
		$grid->setIf($x + $dx, $z + $dz, 0, self::CORRIDOR);
		for($i = 0; $i < 8; ++$i){
			$next = $this->random->nextBoundedInt(4);
			if($next === MansionDirection::opposite($direction) || ($next === MansionDirection::EAST && !$this->random->nextBoolean())) continue;
			[$nx, $nz] = MansionDirection::offset($next);
			$frontX = $x + $dx;
			$frontZ = $z + $dz;
			if($grid->get($frontX + $nx, $frontZ + $nz) === 0 && $grid->get($frontX + $nx * 2, $frontZ + $nz * 2) === 0){
				$this->recursiveCorridor($grid, $frontX + $nx, $frontZ + $nz, $next, $depth - 1);
				break;
			}
		}
		foreach([MansionDirection::clockwise($direction), MansionDirection::counterClockwise($direction)] as $side){
			[$sx, $sz] = MansionDirection::offset($side);
			$grid->setIf($x + $sx, $z + $sz, 0, self::ROOM);
			$grid->setIf($x + $dx + $sx, $z + $dz + $sz, 0, self::ROOM);
			$grid->setIf($x + $sx * 2, $z + $sz * 2, 0, self::ROOM);
		}
		$grid->setIf($x + $dx * 2, $z + $dz * 2, 0, self::ROOM);
	}

	private function cleanEdges(MansionSimpleGrid $grid) : bool{
		$changed = false;
		for($z = 0; $z < $grid->height(); ++$z){
			for($x = 0; $x < $grid->width(); ++$x){
				if($grid->get($x, $z) !== 0) continue;
				$adjacent = (int) self::isHouse($grid, $x + 1, $z) + (int) self::isHouse($grid, $x - 1, $z) + (int) self::isHouse($grid, $x, $z + 1) + (int) self::isHouse($grid, $x, $z - 1);
				$diagonal = (int) self::isHouse($grid, $x + 1, $z + 1) + (int) self::isHouse($grid, $x - 1, $z + 1) + (int) self::isHouse($grid, $x + 1, $z - 1) + (int) self::isHouse($grid, $x - 1, $z - 1);
				if($adjacent >= 3 || ($adjacent === 2 && $diagonal <= 1)){
					$grid->set($x, $z, self::ROOM);
					$changed = true;
				}
			}
		}
		return $changed;
	}

	private function setupThirdFloor() : void{
		$candidates = [];
		for($z = 0; $z < 11; ++$z){
			for($x = 0; $x < 11; ++$x){
				$value = $this->floorRooms[1]->get($x, $z);
				if(($value & 0xf0000) === self::ROOM_1X2 && ($value & self::ROOM_DOOR) !== 0) $candidates[] = [$x, $z];
			}
		}
		if($candidates === []){
			$this->thirdFloorGrid->fill(0, 0, 11, 11, self::BLOCKED);
			return;
		}
		[$x, $z] = $candidates[$this->random->nextBoundedInt(count($candidates))];
		$value = $this->floorRooms[1]->get($x, $z);
		$this->floorRooms[1]->set($x, $z, $value | self::ROOM_STAIRS);
		$direction = $this->get1x2RoomDirection($x, $z, 1, $value & 0xffff);
		if($direction === null) return;
		[$dx, $dz] = MansionDirection::offset($direction);
		$landingX = $x + $dx;
		$landingZ = $z + $dz;
		for($zz = 0; $zz < 11; ++$zz){
			for($xx = 0; $xx < 11; ++$xx){
				if(!self::isHouse($this->baseGrid, $xx, $zz)) $this->thirdFloorGrid->set($xx, $zz, self::BLOCKED);
				elseif($xx === $x && $zz === $z) $this->thirdFloorGrid->set($xx, $zz, self::START);
				elseif($xx === $landingX && $zz === $landingZ){
					$this->thirdFloorGrid->set($xx, $zz, self::START);
					$this->floorRooms[2]->set($xx, $zz, self::ROOM_CORRIDOR);
				}
			}
		}
		$directions = [];
		foreach(MansionDirection::HORIZONTAL as $candidate){
			[$cx, $cz] = MansionDirection::offset($candidate);
			if($this->thirdFloorGrid->get($landingX + $cx, $landingZ + $cz) === 0) $directions[] = $candidate;
		}
		if($directions === []){
			$this->thirdFloorGrid->fill(0, 0, 11, 11, self::BLOCKED);
			$this->floorRooms[1]->set($x, $z, $value);
			return;
		}
		$direction = $directions[$this->random->nextBoundedInt(count($directions))];
		[$dx, $dz] = MansionDirection::offset($direction);
		$this->recursiveCorridor($this->thirdFloorGrid, $landingX + $dx, $landingZ + $dz, $direction, 4);
		while($this->cleanEdges($this->thirdFloorGrid)){}
	}

	private function identifyRooms(MansionSimpleGrid $layout, MansionSimpleGrid $rooms) : void{
		$cells = [];
		for($z = 0; $z < $layout->height(); ++$z) for($x = 0; $x < $layout->width(); ++$x) if($layout->get($x, $z) === self::ROOM) $cells[] = [$x, $z];
		for($i = count($cells) - 1; $i > 0; --$i){
			$j = $this->random->nextBoundedInt($i + 1);
			[$cells[$i], $cells[$j]] = [$cells[$j], $cells[$i]];
		}
		$roomId = 10;
		foreach($cells as [$x, $z]){
			if($rooms->get($x, $z) !== 0) continue;
			$minX = $maxX = $x;
			$minZ = $maxZ = $z;
			$type = self::ROOM_1X1;
			if($rooms->get($x + 1, $z) === 0 && $rooms->get($x, $z + 1) === 0 && $rooms->get($x + 1, $z + 1) === 0 && $layout->get($x + 1, $z) === self::ROOM && $layout->get($x, $z + 1) === self::ROOM && $layout->get($x + 1, $z + 1) === self::ROOM){ $maxX = $x + 1; $maxZ = $z + 1; $type = self::ROOM_2X2; }
			elseif($rooms->get($x - 1, $z) === 0 && $rooms->get($x, $z + 1) === 0 && $rooms->get($x - 1, $z + 1) === 0 && $layout->get($x - 1, $z) === self::ROOM && $layout->get($x, $z + 1) === self::ROOM && $layout->get($x - 1, $z + 1) === self::ROOM){ $minX = $x - 1; $maxZ = $z + 1; $type = self::ROOM_2X2; }
			elseif($rooms->get($x - 1, $z) === 0 && $rooms->get($x, $z - 1) === 0 && $rooms->get($x - 1, $z - 1) === 0 && $layout->get($x - 1, $z) === self::ROOM && $layout->get($x, $z - 1) === self::ROOM && $layout->get($x - 1, $z - 1) === self::ROOM){ $minX = $x - 1; $minZ = $z - 1; $type = self::ROOM_2X2; }
			elseif($rooms->get($x + 1, $z) === 0 && $layout->get($x + 1, $z) === self::ROOM){ $maxX = $x + 1; $type = self::ROOM_1X2; }
			elseif($rooms->get($x, $z + 1) === 0 && $layout->get($x, $z + 1) === self::ROOM){ $maxZ = $z + 1; $type = self::ROOM_1X2; }
			elseif($rooms->get($x - 1, $z) === 0 && $layout->get($x - 1, $z) === self::ROOM){ $minX = $x - 1; $type = self::ROOM_1X2; }
			elseif($rooms->get($x, $z - 1) === 0 && $layout->get($x, $z - 1) === self::ROOM){ $minZ = $z - 1; $type = self::ROOM_1X2; }
			$originX = $this->random->nextBoolean() ? $minX : $maxX;
			$originZ = $this->random->nextBoolean() ? $minZ : $maxZ;
			$door = self::ROOM_DOOR;
			for($attempt = 0; $attempt < 4 && !$layout->edgesTo($originX, $originZ, self::CORRIDOR); ++$attempt){
				if(($attempt & 1) === 0) $originX = $originX === $minX ? $maxX : $minX;
				else $originZ = $originZ === $minZ ? $maxZ : $minZ;
			}
			if(!$layout->edgesTo($originX, $originZ, self::CORRIDOR)){ $door = 0; $originX = $minX; $originZ = $minZ; }
			for($zz = $minZ; $zz <= $maxZ; ++$zz) for($xx = $minX; $xx <= $maxX; ++$xx) $rooms->set($xx, $zz, $type | $roomId | ($xx === $originX && $zz === $originZ ? self::ROOM_ORIGIN | $door : 0));
			++$roomId;
		}
	}
}

final class MansionSimpleGrid{
	private array $cells = [];
	public function __construct(private int $width, private int $height, private int $outside){ for($x = 0; $x < $width; ++$x) $this->cells[$x] = array_fill(0, $height, 0); }
	public function width() : int{ return $this->width; }
	public function height() : int{ return $this->height; }
	public function set(int $x, int $z, int $value) : void{ if($x >= 0 && $x < $this->width && $z >= 0 && $z < $this->height) $this->cells[$x][$z] = $value; }
	public function fill(int $x0, int $z0, int $x1, int $z1, int $value) : void{ for($z = $z0; $z <= $z1; ++$z) for($x = $x0; $x <= $x1; ++$x) $this->set($x, $z, $value); }
	public function get(int $x, int $z) : int{ return $x >= 0 && $x < $this->width && $z >= 0 && $z < $this->height ? $this->cells[$x][$z] : $this->outside; }
	public function setIf(int $x, int $z, int $expected, int $value) : void{ if($this->get($x, $z) === $expected) $this->set($x, $z, $value); }
	public function edgesTo(int $x, int $z, int $value) : bool{ return $this->get($x - 1, $z) === $value || $this->get($x + 1, $z) === $value || $this->get($x, $z - 1) === $value || $this->get($x, $z + 1) === $value; }
}

final class MansionDirection{
	public const SOUTH = 0;
	public const WEST = 1;
	public const NORTH = 2;
	public const EAST = 3;
	public const UP = 4;
	public const HORIZONTAL = [self::SOUTH, self::WEST, self::NORTH, self::EAST];
	public static function offset(int $direction) : array{ return match($direction){ self::SOUTH => [0, 1], self::WEST => [-1, 0], self::NORTH => [0, -1], self::EAST => [1, 0], default => [0, 0] }; }
	public static function clockwise(int $direction) : int{ return ($direction + 1) & 3; }
	public static function counterClockwise(int $direction) : int{ return ($direction + 3) & 3; }
	public static function opposite(int $direction) : int{ return ($direction + 2) & 3; }
}
