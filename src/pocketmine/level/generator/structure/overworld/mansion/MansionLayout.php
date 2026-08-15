<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure\overworld\mansion;

use pocketmine\utils\Random;

/**
 * Woodland mansion piece layout.
 *
 * Every piece position, rotation and mirror follows the vanilla Java WoodlandMansionPieces
 * geometry (verified against the 1.12.2 bytecode), which is the same layout the mansion
 * NBT templates were authored for. Together with the Java anchor/rotation convention in
 * MansionTemplate the generated pieces line up exactly: walls meet corners, floors sit
 * under walls and rooms, roofs rest on the wall ring.
 */
final class MansionLayout{
	private int $startX;
	private int $startZ;

	public function __construct(private Random $random){}

	/**
	 * @return array<int, array{0:string,1:int,2:int,3:int,4:int,5:int}> [name, x, y, z, rotation, mirror]
	 */
	public function create(int $originX, int $originY, int $originZ, int $rotation, MansionGrid $grid) : array{
		$pieces = [];
		$cursor = [$originX, $originY, $originZ, $rotation, "wall_flat"];
		// entrance piece at cursor + rotated WEST(9); cursor moves rotated SOUTH(16)
		$this->addEntrance($pieces, $cursor);
		$upper = [$cursor[0], $cursor[1] + 8, $cursor[2], $cursor[3], "wall_window"];
		$this->startX = $grid->getEntranceX() + 1; // 8
		$this->startZ = $grid->getEntranceY() + 1; // 5
		$this->traverseOuterWalls($pieces, $cursor, $grid->getBaseGrid(), MansionDirection::SOUTH, $this->startX, $this->startZ, $grid->getEntranceX() + 1, $grid->getEntranceY());
		$this->traverseOuterWalls($pieces, $upper, $grid->getBaseGrid(), MansionDirection::SOUTH, $this->startX, $this->startZ, $grid->getEntranceX() + 1, $grid->getEntranceY());
		// third floor
		$third = [$cursor[0], $cursor[1] + 19, $cursor[2], $cursor[3], "wall_window"];
		$thirdGrid = $grid->getThirdFloorGrid();
		$found = false;
		for($z = 0; $z < $thirdGrid->height() && !$found; ++$z){
			for($x = $thirdGrid->width() - 1; $x >= 0; --$x){
				if(!MansionGrid::isHouse($thirdGrid, $x, $z)) continue;
				$this->offsetCursor($third, MansionDirection::SOUTH, 8 + ($z - $this->startZ) * 8);
				$this->offsetCursor($third, MansionDirection::EAST, ($x - $this->startX) * 8);
				$this->traverseWallPiece($pieces, $third);
				$this->traverseOuterWalls($pieces, $third, $thirdGrid, MansionDirection::SOUTH, $x, $z, $x, $z);
				$found = true;
				break;
			}
		}
		$this->createRoof($pieces, $originX, $originY + 16, $originZ, $rotation, $grid->getBaseGrid(), $thirdGrid);
		$this->createRoof($pieces, $originX, $originY + 27, $originZ, $rotation, $thirdGrid, null);
		for($floor = 0; $floor < 3; ++$floor){
			$this->createFloor($pieces, $originX, $originY + $floor * 8 + ($floor === 2 ? 3 : 0), $originZ, $rotation, $floor, $grid);
		}
		return $pieces;
	}

	private function createFloor(array &$pieces, int $originX, int $y, int $originZ, int $rotation, int $floor, MansionGrid $grid) : void{
		$layout = $floor === 2 ? $grid->getThirdFloorGrid() : $grid->getBaseGrid();
		$rooms = $grid->getFloorRooms($floor);
		$wall = $floor === 0 ? "indoors_wall" : "indoors_wall_2";
		$doorWall = $floor === 0 ? "indoors_door" : "indoors_door_2";
		$carpetSouth = $floor === 0 ? "carpet_south" : "carpet_south_2";
		$carpetWest = $floor === 0 ? "carpet_west" : "carpet_west_2";
		// vanilla pass 1: all corridor floors and carpets
		for($z = 0; $z < $layout->height(); ++$z){
			for($x = 0; $x < $layout->width(); ++$x){
				if($layout->get($x, $z) !== MansionGrid::CORRIDOR) continue;
				[$cellX, $cellZ] = $this->cellPosition($originX, $originZ, $rotation, $x, $z);
				$pieces[] = ["corridor_floor", $cellX, $y, $cellZ, $rotation, 0];
				// vanilla: carpet_north and carpet_east are placed one block up (offset(...).up())
				if($layout->get($x, $z - 1) === MansionGrid::CORRIDOR || ($rooms->get($x, $z - 1) & MansionGrid::ROOM_CORRIDOR) !== 0) $this->pieceAt($pieces, "carpet_north", $cellX, $y + 1, $cellZ, $rotation, MansionDirection::EAST, 1);
				if($layout->get($x + 1, $z) === MansionGrid::CORRIDOR || ($rooms->get($x + 1, $z) & MansionGrid::ROOM_CORRIDOR) !== 0){ [$px, $pz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::SOUTH, 1); [$px, $pz] = $this->offset($px, $pz, $rotation, MansionDirection::EAST, 5); $pieces[] = ["carpet_east", $px, $y + 1, $pz, $rotation, 0]; }
				if($layout->get($x, $z + 1) === MansionGrid::CORRIDOR || ($rooms->get($x, $z + 1) & MansionGrid::ROOM_CORRIDOR) !== 0){ [$px, $pz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::SOUTH, 5); [$px, $pz] = $this->offset($px, $pz, $rotation, MansionDirection::WEST, 1); $pieces[] = [$carpetSouth, $px, $y, $pz, $rotation, 0]; }
				if($layout->get($x - 1, $z) === MansionGrid::CORRIDOR || ($rooms->get($x - 1, $z) & MansionGrid::ROOM_CORRIDOR) !== 0){ [$px, $pz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::WEST, 1); [$px, $pz] = $this->offset($px, $pz, $rotation, MansionDirection::NORTH, 1); $pieces[] = [$carpetWest, $px, $y, $pz, $rotation, 0]; }
			}
		}
		// vanilla pass 2: interior walls and rooms
		for($z = 0; $z < $layout->height(); ++$z){
			for($x = 0; $x < $layout->width(); ++$x){
				$isLanding = $floor === 2 && $layout->get($x, $z) === MansionGrid::START;
				if($layout->get($x, $z) === MansionGrid::ROOM || $isLanding){
					[$cellX, $cellZ] = $this->cellPosition($originX, $originZ, $rotation, $x, $z);
					$value = $rooms->get($x, $z);
					$type = $value & 0xf0000;
					$roomId = $value & 0xffff;
					$isLanding = $isLanding && ($value & MansionGrid::ROOM_CORRIDOR) !== 0;
					$door = $this->doorDirection($layout, $x, $z, $value);
					// vanilla room/wall anchor: cell + rotated WEST(1)
					[$wallX, $wallZ] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::WEST, 1);
					if(MansionGrid::isHouse($layout, $x - 1, $z) && !$grid->isRoomId($x - 1, $z, $floor, $roomId)){
						$pieces[] = [$door === MansionDirection::WEST ? $doorWall : $wall, $wallX, $y, $wallZ, $rotation, 0];
					}
					if($layout->get($x + 1, $z) === MansionGrid::CORRIDOR && !$isLanding){
						[$wx, $wz] = $this->offset($wallX, $wallZ, $rotation, MansionDirection::EAST, 8);
						$pieces[] = [$door === MansionDirection::EAST ? $doorWall : $wall, $wx, $y, $wz, $rotation, 0];
					}
					if(MansionGrid::isHouse($layout, $x, $z + 1) && !$grid->isRoomId($x, $z + 1, $floor, $roomId)){
						[$wx, $wz] = $this->offset($wallX, $wallZ, $rotation, MansionDirection::SOUTH, 7);
						[$wx, $wz] = $this->offset($wx, $wz, $rotation, MansionDirection::EAST, 7);
						$pieces[] = [$door === MansionDirection::SOUTH ? $doorWall : $wall, $wx, $y, $wz, ($rotation + 1) & 3, 0];
					}
					if($layout->get($x, $z - 1) === MansionGrid::CORRIDOR && !$isLanding){
						[$wx, $wz] = $this->offset($wallX, $wallZ, $rotation, MansionDirection::NORTH, 1);
						[$wx, $wz] = $this->offset($wx, $wz, $rotation, MansionDirection::EAST, 7);
						$pieces[] = [$door === MansionDirection::NORTH ? $doorWall : $wall, $wx, $y, $wz, ($rotation + 1) & 3, 0];
					}
					if($type === MansionGrid::ROOM_1X1){
						$this->addRoom1x1($pieces, $wallX, $y, $wallZ, $rotation, $door, $floor);
					}elseif($type === MansionGrid::ROOM_1X2 && $door !== null){
						$pair = $grid->get1x2RoomDirection($x, $z, $floor, $roomId);
						$this->addRoom1x2($pieces, $wallX, $y, $wallZ, $rotation, $pair, $door, $floor, ($value & MansionGrid::ROOM_STAIRS) !== 0);
					}elseif($type === MansionGrid::ROOM_2X2 && $door !== null && $door !== MansionDirection::UP){
						$pair = MansionDirection::clockwise($door);
						[$dx, $dz] = MansionDirection::offset($pair);
						if(!$grid->isRoomId($x + $dx, $z + $dz, $floor, $roomId)) $pair = MansionDirection::opposite($pair);
						$this->addRoom2x2($pieces, $wallX, $y, $wallZ, $rotation, $pair, $door, $floor);
					}elseif($type === MansionGrid::ROOM_2X2 && $door === MansionDirection::UP){
						$this->addRoom2x2Secret($pieces, $wallX, $y, $wallZ, $rotation);
					}
				}
			}
		}
	}

	/**
	 * Vanilla door selection: candidates only when ROOM_DOOR is set; UP when the room is an
	 * origin without corridor adjacency; null otherwise.
	 */
	private function doorDirection(MansionSimpleGrid $layout, int $x, int $z, int $value) : ?int{
		$candidates = [];
		if(($value & MansionGrid::ROOM_DOOR) !== 0){
			foreach(MansionDirection::HORIZONTAL as $direction){
				[$dx, $dz] = MansionDirection::offset($direction);
				if($layout->get($x + $dx, $z + $dz) === MansionGrid::CORRIDOR) $candidates[] = $direction;
			}
		}
		if($candidates !== []) return $candidates[$this->random->nextBoundedInt(count($candidates))];
		if(($value & MansionGrid::ROOM_ORIGIN) !== 0) return MansionDirection::UP;
		return null;
	}

	private function addRoom1x1(array &$pieces, int $x, int $y, int $z, int $baseRotation, ?int $door, int $floor) : void{
		// vanilla always draws the regular room name first; the secret name only overrides it
		$name = $floor === 0 ? "1x1_a" . (1 + $this->random->nextBoundedInt(5)) : "1x1_b" . (1 + $this->random->nextBoundedInt(4));
		// vanilla offset vector: Template#func_191121_a((1,0,0), NONE, doorRotation, 7, 7),
		// then rotated by the mansion rotation with the negative-coordinate convention.
		if($door === MansionDirection::EAST){
			[$vx, $vz] = [1, 0];
			$doorRotation = 0;
		}elseif($door === MansionDirection::SOUTH){
			[$vx, $vz] = [7, 0];
			$doorRotation = 1;
		}elseif($door === MansionDirection::WEST){
			[$vx, $vz] = [7, 6];
			$doorRotation = 2;
		}elseif($door === MansionDirection::NORTH){
			[$vx, $vz] = [1, 6];
			$doorRotation = 3;
		}else{ // UP or null: secret room, extra draw
			$name = "1x1_as" . (1 + $this->random->nextBoundedInt(4));
			[$vx, $vz] = [1, 0];
			$doorRotation = 0;
		}
		[$ox, $oz] = match($baseRotation & 3){
			1 => [-$vz, $vx],
			2 => [-$vx, -$vz],
			3 => [$vz, -$vx],
			default => [$vx, $vz]
		};
		$pieces[] = [$name, $x + $ox, $y, $z + $oz, ($baseRotation + $doorRotation) & 3, 0];
	}

	private function addRoom1x2(array &$pieces, int $x, int $y, int $z, int $baseRotation, ?int $pair, int $door, int $floor, bool $stairs) : void{
		if($pair === null) return;
		// verified against the 1.12.2 bytecode: branches are (door, pair)
		if($door === MansionDirection::EAST && $pair === MansionDirection::SOUTH){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 1);
			$pieces[] = [$this->room1x2Name(false, $floor, $stairs), $x, $y, $z, $baseRotation, 0];
		}elseif($door === MansionDirection::EAST && $pair === MansionDirection::NORTH){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 1);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::SOUTH, 6);
			$pieces[] = [$this->room1x2Name(false, $floor, $stairs), $x, $y, $z, $baseRotation, 1];
		}elseif($door === MansionDirection::WEST && $pair === MansionDirection::NORTH){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 7);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::SOUTH, 6);
			$pieces[] = [$this->room1x2Name(false, $floor, $stairs), $x, $y, $z, ($baseRotation + 2) & 3, 0];
		}elseif($door === MansionDirection::WEST && $pair === MansionDirection::SOUTH){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 7);
			$pieces[] = [$this->room1x2Name(false, $floor, $stairs), $x, $y, $z, $baseRotation, 2];
		}elseif($door === MansionDirection::SOUTH && $pair === MansionDirection::EAST){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 1);
			$pieces[] = [$this->room1x2Name(false, $floor, $stairs), $x, $y, $z, ($baseRotation + 1) & 3, 1];
		}elseif($door === MansionDirection::SOUTH && $pair === MansionDirection::WEST){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 7);
			$pieces[] = [$this->room1x2Name(false, $floor, $stairs), $x, $y, $z, ($baseRotation + 1) & 3, 0];
		}elseif($door === MansionDirection::NORTH && $pair === MansionDirection::WEST){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 7);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::SOUTH, 6);
			$pieces[] = [$this->room1x2Name(false, $floor, $stairs), $x, $y, $z, ($baseRotation + 1) & 3, 2];
		}elseif($door === MansionDirection::NORTH && $pair === MansionDirection::EAST){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 1);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::SOUTH, 6);
			$pieces[] = [$this->room1x2Name(false, $floor, $stairs), $x, $y, $z, ($baseRotation + 3) & 3, 0];
		}elseif($door === MansionDirection::SOUTH && $pair === MansionDirection::NORTH){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 1);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::NORTH, 8);
			$pieces[] = [$this->room1x2Name(true, $floor, $stairs), $x, $y, $z, $baseRotation, 0];
		}elseif($door === MansionDirection::NORTH && $pair === MansionDirection::SOUTH){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 7);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::SOUTH, 14);
			$pieces[] = [$this->room1x2Name(true, $floor, $stairs), $x, $y, $z, ($baseRotation + 2) & 3, 0];
		}elseif($door === MansionDirection::WEST && $pair === MansionDirection::EAST){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 15);
			$pieces[] = [$this->room1x2Name(true, $floor, $stairs), $x, $y, $z, ($baseRotation + 1) & 3, 0];
		}elseif($door === MansionDirection::EAST && $pair === MansionDirection::WEST){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::WEST, 7);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::SOUTH, 6);
			$pieces[] = [$this->room1x2Name(true, $floor, $stairs), $x, $y, $z, ($baseRotation + 3) & 3, 0];
		}elseif($door === MansionDirection::UP && $pair === MansionDirection::EAST){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 15);
			$pieces[] = [$this->room1x2SecretName($floor), $x, $y, $z, ($baseRotation + 1) & 3, 0];
		}elseif($door === MansionDirection::UP && $pair === MansionDirection::SOUTH){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 1);
			$pieces[] = [$this->room1x2SecretName($floor), $x, $y, $z, $baseRotation, 0];
		}elseif($door === MansionDirection::UP && $pair === MansionDirection::WEST){
			// mirrored counterpart of the (UP, EAST) branch so the door-less room still gets a floor
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 15);
			$pieces[] = [$this->room1x2SecretName($floor), $x, $y, $z, ($baseRotation + 1) & 3, 2];
		}elseif($door === MansionDirection::UP && $pair === MansionDirection::NORTH){
			// mirrored counterpart of the (UP, SOUTH) branch so the door-less room still gets a floor
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 1);
			$pieces[] = [$this->room1x2SecretName($floor), $x, $y, $z, $baseRotation, 1];
		}
		// any other (door, pair) combination places nothing, like vanilla
	}

	private function room1x2SecretName(int $floor) : string{
		// used by the door-less 1x2 rooms
		return $floor === 0 ? "1x2_s" . (1 + $this->random->nextBoundedInt(2)) : "1x2_se1";
	}

	private function room1x2Name(bool $parallel, int $floor, bool $stairs) : string{
		if($floor === 0) return $parallel ? "1x2_b" . (1 + $this->random->nextBoundedInt(5)) : "1x2_a" . (1 + $this->random->nextBoundedInt(9));
		return $parallel ? ($stairs ? "1x2_d_stairs" : "1x2_d" . (1 + $this->random->nextBoundedInt(5))) : ($stairs ? "1x2_c_stairs" : "1x2_c" . (1 + $this->random->nextBoundedInt(4)));
	}

	private function addRoom2x2(array &$pieces, int $x, int $y, int $z, int $baseRotation, int $pair, int $door, int $floor) : void{
		$name = $floor === 0 ? "2x2_a" . (1 + $this->random->nextBoundedInt(4)) : "2x2_b" . (1 + $this->random->nextBoundedInt(5));
		if($door === MansionDirection::EAST && $pair === MansionDirection::SOUTH){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, -7);
			$pieces[] = [$name, $x, $y, $z, $baseRotation, 0];
		}elseif($door === MansionDirection::EAST && $pair === MansionDirection::NORTH){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, -7);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::SOUTH, 6);
			$pieces[] = [$name, $x, $y, $z, $baseRotation, 1];
		}elseif($door === MansionDirection::NORTH && $pair === MansionDirection::EAST){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 1);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::SOUTH, 14);
			$pieces[] = [$name, $x, $y, $z, ($baseRotation + 3) & 3, 0];
		}elseif($door === MansionDirection::NORTH && $pair === MansionDirection::WEST){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 7);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::SOUTH, 14);
			$pieces[] = [$name, $x, $y, $z, ($baseRotation + 3) & 3, 1];
		}elseif($door === MansionDirection::SOUTH && $pair === MansionDirection::WEST){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 7);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::NORTH, 8);
			$pieces[] = [$name, $x, $y, $z, ($baseRotation + 1) & 3, 0];
		}elseif($door === MansionDirection::SOUTH && $pair === MansionDirection::EAST){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 1);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::NORTH, 8);
			$pieces[] = [$name, $x, $y, $z, ($baseRotation + 1) & 3, 1];
		}elseif($door === MansionDirection::WEST && $pair === MansionDirection::NORTH){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 15);
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::SOUTH, 6);
			$pieces[] = [$name, $x, $y, $z, ($baseRotation + 2) & 3, 0];
		}elseif($door === MansionDirection::WEST && $pair === MansionDirection::SOUTH){
			[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 15);
			$pieces[] = [$name, $x, $y, $z, $baseRotation, 2];
		}else{
			// vanilla fall-through: no offset, no rotation change, no mirror
			$pieces[] = [$name, $x, $y, $z, $baseRotation, 0];
		}
	}

	private function addRoom2x2Secret(array &$pieces, int $x, int $y, int $z, int $baseRotation) : void{
		[$x, $z] = $this->offset($x, $z, $baseRotation, MansionDirection::EAST, 1);
		$pieces[] = ["2x2_s1", $x, $y, $z, $baseRotation, 0];
	}

	private function createRoof(array &$pieces, int $originX, int $y, int $originZ, int $rotation, MansionSimpleGrid $lower, ?MansionSimpleGrid $upper) : void{
		for($z = 0; $z < $lower->height(); ++$z){
			for($x = 0; $x < $lower->width(); ++$x){
				[$cellX, $cellZ] = $this->cellPosition($originX, $originZ, $rotation, $x, $z);
				if(MansionGrid::isHouse($lower, $x, $z) && !($upper !== null && MansionGrid::isHouse($upper, $x, $z))){
					$pieces[] = ["roof", $cellX, $y + 3, $cellZ, $rotation, 0];
					if(!MansionGrid::isHouse($lower, $x + 1, $z)){
						[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::EAST, 6);
						$pieces[] = ["roof_front", $rx, $y, $rz, $rotation, 0];
					}
					if(!MansionGrid::isHouse($lower, $x - 1, $z)){
						[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::EAST, 0);
						[$rx, $rz] = $this->offset($rx, $rz, $rotation, MansionDirection::SOUTH, 7);
						$pieces[] = ["roof_front", $rx, $y, $rz, ($rotation + 2) & 3, 0];
					}
					if(!MansionGrid::isHouse($lower, $x, $z - 1)){
						[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::WEST, 1);
						$pieces[] = ["roof_front", $rx, $y, $rz, ($rotation + 3) & 3, 0];
					}
					if(!MansionGrid::isHouse($lower, $x, $z + 1)){
						[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::EAST, 6);
						[$rx, $rz] = $this->offset($rx, $rz, $rotation, MansionDirection::SOUTH, 6);
						$pieces[] = ["roof_front", $rx, $y, $rz, ($rotation + 1) & 3, 0];
					}
				}
			}
		}
		if($upper !== null){
			for($z = 0; $z < $lower->height(); ++$z){
				for($x = 0; $x < $lower->width(); ++$x){
					[$cellX, $cellZ] = $this->cellPosition($originX, $originZ, $rotation, $x, $z);
					if(MansionGrid::isHouse($lower, $x, $z) && MansionGrid::isHouse($upper, $x, $z)){
						if(!MansionGrid::isHouse($lower, $x + 1, $z)){
							[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::EAST, 7);
							$pieces[] = ["small_wall", $rx, $y, $rz, $rotation, 0];
						}
						if(!MansionGrid::isHouse($lower, $x - 1, $z)){
							[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::WEST, 1);
							[$rx, $rz] = $this->offset($rx, $rz, $rotation, MansionDirection::SOUTH, 6);
							$pieces[] = ["small_wall", $rx, $y, $rz, ($rotation + 2) & 3, 0];
						}
						if(!MansionGrid::isHouse($lower, $x, $z - 1)){
							[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::EAST, 0);
							[$rx, $rz] = $this->offset($rx, $rz, $rotation, MansionDirection::NORTH, 1);
							$pieces[] = ["small_wall", $rx, $y, $rz, ($rotation + 3) & 3, 0];
						}
						if(!MansionGrid::isHouse($lower, $x, $z + 1)){
							[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::EAST, 6);
							[$rx, $rz] = $this->offset($rx, $rz, $rotation, MansionDirection::SOUTH, 7);
							$pieces[] = ["small_wall", $rx, $y, $rz, ($rotation + 1) & 3, 0];
						}
						if(!MansionGrid::isHouse($lower, $x + 1, $z)){
							if(!MansionGrid::isHouse($lower, $x, $z - 1)){
								[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::EAST, 7);
								[$rx, $rz] = $this->offset($rx, $rz, $rotation, MansionDirection::NORTH, 2);
								$pieces[] = ["small_wall_corner", $rx, $y, $rz, $rotation, 0];
							}
							if(!MansionGrid::isHouse($lower, $x, $z + 1)){
								[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::EAST, 8);
								[$rx, $rz] = $this->offset($rx, $rz, $rotation, MansionDirection::SOUTH, 7);
								$pieces[] = ["small_wall_corner", $rx, $y, $rz, ($rotation + 1) & 3, 0];
							}
						}
						if(!MansionGrid::isHouse($lower, $x - 1, $z)){
							if(!MansionGrid::isHouse($lower, $x, $z - 1)){
								[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::WEST, 2);
								[$rx, $rz] = $this->offset($rx, $rz, $rotation, MansionDirection::NORTH, 1);
								$pieces[] = ["small_wall_corner", $rx, $y, $rz, ($rotation + 3) & 3, 0];
							}
							if(!MansionGrid::isHouse($lower, $x, $z + 1)){
								[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::WEST, 1);
								[$rx, $rz] = $this->offset($rx, $rz, $rotation, MansionDirection::SOUTH, 8);
								$pieces[] = ["small_wall_corner", $rx, $y, $rz, ($rotation + 2) & 3, 0];
							}
						}
					}
				}
			}
		}
		for($z = 0; $z < $lower->height(); ++$z){
			for($x = 0; $x < $lower->width(); ++$x){
				[$cellX, $cellZ] = $this->cellPosition($originX, $originZ, $rotation, $x, $z);
				if(!MansionGrid::isHouse($lower, $x, $z) || ($upper !== null && MansionGrid::isHouse($upper, $x, $z))) continue;
				if(!MansionGrid::isHouse($lower, $x + 1, $z)){
					[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::EAST, 6);
					if(!MansionGrid::isHouse($lower, $x, $z + 1)){
						[$cx, $cz] = $this->offset($rx, $rz, $rotation, MansionDirection::SOUTH, 6);
						$pieces[] = ["roof_corner", $cx, $y, $cz, $rotation, 0];
					}elseif(MansionGrid::isHouse($lower, $x + 1, $z + 1)){
						[$cx, $cz] = $this->offset($rx, $rz, $rotation, MansionDirection::SOUTH, 5);
						$pieces[] = ["roof_inner_corner", $cx, $y, $cz, $rotation, 0];
					}
					if(!MansionGrid::isHouse($lower, $x, $z - 1)){
						$pieces[] = ["roof_corner", $rx, $y, $rz, ($rotation + 3) & 3, 0];
					}elseif(MansionGrid::isHouse($lower, $x + 1, $z - 1)){
						[$cx, $cz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::EAST, 9);
						[$cx, $cz] = $this->offset($cx, $cz, $rotation, MansionDirection::NORTH, 2);
						$pieces[] = ["roof_inner_corner", $cx, $y, $cz, ($rotation + 1) & 3, 0];
					}
				}
				if(!MansionGrid::isHouse($lower, $x - 1, $z)){
					[$rx, $rz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::EAST, 0);
					[$rx, $rz] = $this->offset($rx, $rz, $rotation, MansionDirection::SOUTH, 0);
					if(!MansionGrid::isHouse($lower, $x, $z + 1)){
						[$cx, $cz] = $this->offset($rx, $rz, $rotation, MansionDirection::SOUTH, 6);
						$pieces[] = ["roof_corner", $cx, $y, $cz, ($rotation + 1) & 3, 0];
					}elseif(MansionGrid::isHouse($lower, $x - 1, $z + 1)){
						[$cx, $cz] = $this->offset($rx, $rz, $rotation, MansionDirection::SOUTH, 8);
						[$cx, $cz] = $this->offset($cx, $cz, $rotation, MansionDirection::WEST, 3);
						$pieces[] = ["roof_inner_corner", $cx, $y, $cz, ($rotation + 3) & 3, 0];
					}
					if(!MansionGrid::isHouse($lower, $x, $z - 1)){
						$pieces[] = ["roof_corner", $rx, $y, $rz, ($rotation + 2) & 3, 0];
					}elseif(MansionGrid::isHouse($lower, $x - 1, $z - 1)){
						[$cx, $cz] = $this->offset($cellX, $cellZ, $rotation, MansionDirection::EAST, 0);
						[$cx, $cz] = $this->offset($cx, $cz, $rotation, MansionDirection::SOUTH, 1);
						$pieces[] = ["roof_inner_corner", $cx, $y, $cz, ($rotation + 2) & 3, 0];
					}
				}
			}
		}
	}

	private function traverseOuterWalls(array &$pieces, array &$cursor, MansionSimpleGrid $grid, int $direction, int $x, int $z, int $endX, int $endZ) : void{
		$initial = $direction;
		$guard = 0;
		while(++$guard < 500){
			[$dx, $dz] = MansionDirection::offset($direction);
			if(!MansionGrid::isHouse($grid, $x + $dx, $z + $dz)){
				$this->traverseTurn($pieces, $cursor);
				$direction = MansionDirection::clockwise($direction);
				if($x !== $endX || $z !== $endZ || $direction !== $initial) $this->traverseWallPiece($pieces, $cursor);
			}else{
				[$lx, $lz] = MansionDirection::offset(MansionDirection::counterClockwise($direction));
				if(MansionGrid::isHouse($grid, $x + $dx + $lx, $z + $dz + $lz)){
					$this->traverseInnerTurn($cursor);
					$x += $dx;
					$z += $dz;
					$direction = MansionDirection::counterClockwise($direction);
				}else{
					$x += $dx;
					$z += $dz;
					if($x !== $endX || $z !== $endZ || $direction !== $initial) $this->traverseWallPiece($pieces, $cursor);
				}
			}
			if($x === $endX && $z === $endZ && $direction === $initial) break;
		}
	}

	private function traverseWallPiece(array &$pieces, array &$cursor) : void{
		$this->addOffsetPiece($pieces, $cursor[4], $cursor, MansionDirection::EAST, 7);
		$this->offsetCursor($cursor, MansionDirection::SOUTH, 8);
	}

	private function traverseTurn(array &$pieces, array &$cursor) : void{
		$this->offsetCursor($cursor, MansionDirection::SOUTH, -1);
		$pieces[] = ["wall_corner", $cursor[0], $cursor[1], $cursor[2], $cursor[3], 0];
		$this->offsetCursor($cursor, MansionDirection::SOUTH, -7);
		$this->offsetCursor($cursor, MansionDirection::WEST, -6);
		$cursor[3] = ($cursor[3] + 1) & 3;
	}

	private function traverseInnerTurn(array &$cursor) : void{
		$this->offsetCursor($cursor, MansionDirection::SOUTH, 6);
		$this->offsetCursor($cursor, MansionDirection::EAST, 8);
		$cursor[3] = ($cursor[3] + 3) & 3;
	}

	private function addEntrance(array &$pieces, array &$cursor) : void{
		$this->addOffsetPiece($pieces, "entrance", $cursor, MansionDirection::WEST, 9);
		$this->offsetCursor($cursor, MansionDirection::SOUTH, 16);
	}

	private function addOffsetPiece(array &$pieces, string $name, array $cursor, int $direction, int $distance) : void{
		[$x, $z] = $this->offset($cursor[0], $cursor[2], $cursor[3], $direction, $distance);
		$pieces[] = [$name, $x, $cursor[1], $z, $cursor[3], 0];
	}

	private function offsetCursor(array &$cursor, int $direction, int $distance) : void{
		[$cursor[0], $cursor[2]] = $this->offset($cursor[0], $cursor[2], $cursor[3], $direction, $distance);
	}

	private function cellPosition(int $originX, int $originZ, int $rotation, int $x, int $z) : array{
		[$px, $pz] = $this->offset($originX, $originZ, $rotation, MansionDirection::SOUTH, 8 + ($z - $this->startZ) * 8);
		return $this->offset($px, $pz, $rotation, MansionDirection::EAST, ($x - $this->startX) * 8);
	}

	private function pieceAt(array &$pieces, string $name, int $x, int $y, int $z, int $rotation, int $direction, int $distance) : void{
		[$x, $z] = $this->offset($x, $z, $rotation, $direction, $distance);
		$pieces[] = [$name, $x, $y, $z, $rotation, 0];
	}

	private function offset(int $x, int $z, int $rotation, int $direction, int $distance) : array{
		$direction = ($direction + $rotation) & 3;
		[$dx, $dz] = MansionDirection::offset($direction);
		return [$x + $dx * $distance, $z + $dz * $distance];
	}
}
