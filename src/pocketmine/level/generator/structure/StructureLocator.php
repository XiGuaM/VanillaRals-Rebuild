<?php

declare(strict_types=1);

namespace pocketmine\level\generator\structure;

use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\NetherGenerator;
use pocketmine\level\generator\OverworldGenerator;
use pocketmine\level\generator\populator\overworld\structure\StrongholdPopulator;
use pocketmine\level\generator\populator\overworld\structure\WoodlandMansionPopulator;
use pocketmine\level\generator\VanillaGenerator;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function array_key_exists;
use function cos;
use function floor;
use function min;
use function round;
use function sin;

final class StructureLocator{
	private const VILLAGE_BIOMES = [1 => true, 2 => true, 5 => true, 12 => true, 30 => true, 35 => true];
	private const DESERT_TEMPLE_BIOMES = [2 => true, 16 => true, 17 => true, 130 => true];
	private const JUNGLE_TEMPLE_BIOMES = [21 => true, 22 => true, 23 => true, 149 => true, 151 => true];
	private const SWAMP_HUT_BIOMES = [6 => true, 134 => true];
	private const MANSION_BIOMES = [29 => true, 51 => true];

	public static function locate(Level $level, string $type, Vector3 $origin) : ?Vector3{
		$generator = $level->getGeneratorInstance();
		$type = strtolower($type);
		if($generator instanceof NetherGenerator){
			return $type === "fortress" || $type === "nether_fortress" ? self::locateFortress($level, $origin) : null;
		}
		if(!($generator instanceof OverworldGenerator)) return null;
		if($type === "stronghold") return self::locateStronghold($level, $origin);
		if($type === "village") return self::locateRegional($level, $origin, 32, 8, 0x9e7f70, self::VILLAGE_BIOMES);
		if($type === "temple") return self::locateScattered($level, $origin, null);
		if($type === "desert_temple" || $type === "desert_pyramid") return self::locateScattered($level, $origin, self::DESERT_TEMPLE_BIOMES);
		if($type === "jungle_temple") return self::locateScattered($level, $origin, self::JUNGLE_TEMPLE_BIOMES);
		if($type === "swamp_hut") return self::locateScattered($level, $origin, self::SWAMP_HUT_BIOMES);
		if($type === "mineshaft") return self::locateMineshaft($level, $origin);
		if($type === "mansion" || $type === "woodland_mansion") return self::locateMansion($level, $origin);
		return null;
	}

	public static function supported(Level $level) : array{
		if($level->getGeneratorInstance() instanceof NetherGenerator) return ["fortress"];
		if($level->getGeneratorInstance() instanceof OverworldGenerator) return ["village", "stronghold", "mineshaft", "temple", "desert_temple", "jungle_temple", "swamp_hut", "mansion"];
		return [];
	}

	private static function locateRegional(Level $level, Vector3 $origin, int $spacing, int $separation, int $salt, array $biomes) : ?Vector3{
		$originRegionX = self::floorDiv((int) floor($origin->x) >> 4, $spacing);
		$originRegionZ = self::floorDiv((int) floor($origin->z) >> 4, $spacing);
		$best = null;
		$bestDistance = PHP_FLOAT_MAX;
		for($radius = 0; $radius <= 96; ++$radius){
			foreach(self::ring($originRegionX, $originRegionZ, $radius) as [$regionX, $regionZ]){
				$random = new Random($regionX * 0x4f9939f508 + $regionZ * 0x1ef1565bd5 + $level->getSeed() + $salt);
				$chunkX = $regionX * $spacing + $random->nextBoundedInt($spacing - $separation);
				$chunkZ = $regionZ * $spacing + $random->nextBoundedInt($spacing - $separation);
				if(!isset($biomes[self::biomeAt($level, $chunkX, $chunkZ)])) continue;
				$distance = self::distanceSquared($origin, $chunkX, $chunkZ);
				if($distance < $bestDistance){ $bestDistance = $distance; $best = self::position($chunkX, $chunkZ); }
			}
			if($best !== null && $radius > 1) return $best;
		}
		return $best;
	}

	private static function locateScattered(Level $level, Vector3 $origin, ?array $requiredBiomes) : ?Vector3{
		$originRegionX = self::floorDiv((int) floor($origin->x) >> 4, 32);
		$originRegionZ = self::floorDiv((int) floor($origin->z) >> 4, 32);
		$best = null;
		$bestDistance = PHP_FLOAT_MAX;
		for($radius = 0; $radius <= 96; ++$radius){
			foreach(self::ring($originRegionX, $originRegionZ, $radius) as [$regionX, $regionZ]){
				$random = new Random($regionX * 341873128712 + $regionZ * 132897987541 + $level->getSeed() + 14357617);
				$chunkX = $regionX * 32 + $random->nextBoundedInt(24);
				$chunkZ = $regionZ * 32 + $random->nextBoundedInt(24);
				$biome = self::biomeAt($level, $chunkX, $chunkZ);
				$valid = $requiredBiomes === null ? isset(self::DESERT_TEMPLE_BIOMES[$biome]) || isset(self::JUNGLE_TEMPLE_BIOMES[$biome]) || isset(self::SWAMP_HUT_BIOMES[$biome]) : isset($requiredBiomes[$biome]);
				if(!$valid) continue;
				$distance = self::distanceSquared($origin, $chunkX, $chunkZ);
				if($distance < $bestDistance){ $bestDistance = $distance; $best = self::position($chunkX, $chunkZ); }
			}
			if($best !== null && $radius > 1) return $best;
		}
		return $best;
	}

	private static function locateStronghold(Level $level, Vector3 $origin) : ?Vector3{
		$random = new Random($level->getSeed());
		$angle = $random->nextDouble() * 6.283185307179586;
		$spread = 3;
		$spreadCount = 0;
		$ring = 0;
		$best = null;
		$bestDistance = PHP_FLOAT_MAX;
		for($i = 0; $i < 32; ++$i){
			$radius = 24 + 36 * $ring + ($random->nextDouble() - 0.5) * 15;
			$chunkX = (int) round(cos($angle) * $radius);
			$chunkZ = (int) round(sin($angle) * $radius);
			if(StrongholdPopulator::isValidBiome(self::biomeAt($level, $chunkX, $chunkZ))){
				$distance = self::distanceSquared($origin, $chunkX, $chunkZ);
				if($distance < $bestDistance){ $bestDistance = $distance; $best = self::position($chunkX, $chunkZ); }
			}
			$angle += 6.283185307179586 / $spread;
			if(++$spreadCount === $spread){
				++$ring; $spreadCount = 0;
				$spread += (int) (2 * $spread / ($ring + 1));
				$spread = min($spread, 32 - $i);
				$angle += $random->nextDouble() * 6.283185307179586;
			}
		}
		return $best;
	}

	private static function locateMineshaft(Level $level, Vector3 $origin) : ?Vector3{
		$originChunkX = (int) floor($origin->x) >> 4;
		$originChunkZ = (int) floor($origin->z) >> 4;
		$seedRandom = new Random($level->getSeed());
		$r1 = $seedRandom->nextInt();
		$r2 = $seedRandom->nextInt();
		for($radius = 0; $radius <= 256; ++$radius){
			foreach(self::ring($originChunkX, $originChunkZ, $radius) as [$chunkX, $chunkZ]){
				$random = new Random(($chunkX * $r1) ^ ($chunkZ * $r2) ^ $level->getSeed());
				if($random->nextBoundedInt(1000) < 4) return self::position($chunkX, $chunkZ);
			}
		}
		return null;
	}

	private static function locateMansion(Level $level, Vector3 $origin) : ?Vector3{
		$originRegionX = self::floorDiv((int) floor($origin->x) >> 4, WoodlandMansionPopulator::SPACING);
		$originRegionZ = self::floorDiv((int) floor($origin->z) >> 4, WoodlandMansionPopulator::SPACING);
		for($radius = 0; $radius <= 96; ++$radius){
			foreach(self::ring($originRegionX, $originRegionZ, $radius) as [$regionX, $regionZ]){
				[$chunkX, $chunkZ] = WoodlandMansionPopulator::candidate($level->getSeed(), $regionX, $regionZ);
				if(isset(self::MANSION_BIOMES[self::biomeAt($level, $chunkX, $chunkZ)])) return self::position($chunkX, $chunkZ);
			}
		}
		return null;
	}

	private static function locateFortress(Level $level, Vector3 $origin) : ?Vector3{
		$originRegionX = self::floorDiv((int) floor($origin->x) >> 4, 16);
		$originRegionZ = self::floorDiv((int) floor($origin->z) >> 4, 16);
		for($radius = 0; $radius <= 96; ++$radius){
			foreach(self::ring($originRegionX, $originRegionZ, $radius) as [$regionX, $regionZ]){
				$random = new Random($regionX ^ ($regionZ << 4) ^ $level->getSeed());
				$random->nextInt();
				if($random->nextBoundedInt(3) !== (0x51d8e999 & 3)) continue;
				return self::position(($regionX << 4) + 4 + $random->nextBoundedInt(8), ($regionZ << 4) + 4 + $random->nextBoundedInt(8));
			}
		}
		return null;
	}

	private static function biomeAt(Level $level, int $chunkX, int $chunkZ) : int{
		$generator = $level->getGeneratorInstance();
		if($generator instanceof VanillaGenerator) return $generator->getBiomeGrid(($chunkX << 4) + 7, ($chunkZ << 4) + 7, 1, 1)[0];
		return -1;
	}

	private static function floorDiv(int $value, int $divisor) : int{ return (int) floor($value / $divisor); }

	private static function position(int $chunkX, int $chunkZ) : Vector3{ return new Vector3(($chunkX << 4) + 8, 64, ($chunkZ << 4) + 8); }

	private static function distanceSquared(Vector3 $origin, int $chunkX, int $chunkZ) : float{
		$x = ($chunkX << 4) + 8 - $origin->x;
		$z = ($chunkZ << 4) + 8 - $origin->z;
		return $x * $x + $z * $z;
	}

	private static function ring(int $centerX, int $centerZ, int $radius) : array{
		if($radius === 0) return [[$centerX, $centerZ]];
		$result = [];
		for($x = -$radius; $x <= $radius; ++$x){ $result[] = [$centerX + $x, $centerZ - $radius]; $result[] = [$centerX + $x, $centerZ + $radius]; }
		for($z = -$radius + 1; $z < $radius; ++$z){ $result[] = [$centerX - $radius, $centerZ + $z]; $result[] = [$centerX + $radius, $centerZ + $z]; }
		return $result;
	}
}
