<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\common;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\populator\Populator;
use pocketmine\level\generator\structure\ScatteredStructurePiece;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

abstract class ScatteredStructurePopulator implements Populator {
    protected const MIN_DISTANCE = 8;
    protected const MAX_DISTANCE = 32;
    
    public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk): void {
		$regionX = self::regionCoordinate($chunk_x);
		$regionZ = self::regionCoordinate($chunk_z);
		$random->setSeed($regionX * 341873128712 + $regionZ * 132897987541 + $world->getSeed() + 14357617);
        if (!$this->canGenerate($chunk_x, $chunk_z, $random, $chunk)) {
            return;
        }
        
        $piece = $this->getPiece($chunk_x, $chunk_z);
        $boundingBox = $piece->getBoundingBox();
        
        if ($boundingBox->getMinChunkX() !== $boundingBox->getMaxChunkX() || 
            $boundingBox->getMinChunkZ() !== $boundingBox->getMaxChunkZ()) {
            
            $generator = $world->getGeneratorInstance();
            $chunks = [];
            
            for ($cX = $boundingBox->getMinChunkX(); $cX <= $boundingBox->getMaxChunkX(); $cX++) {
                for ($cZ = $boundingBox->getMinChunkZ(); $cZ <= $boundingBox->getMaxChunkZ(); $cZ++) {
                    $ck = $world->getChunk($cX, $cZ);
                    if ($ck === null || !$ck->isGenerated()) {
                        if ($ck === null) {
                            $ck = $world->getChunk($cX, $cZ, true);
                        }
                        $chunks[] = $ck;
                    }
                }
            }
            
            if (!empty($chunks)) {
                foreach ($chunks as $chunk) {
            	    $generator->generateChunk($chunk->getX(), $chunk->getZ());
                }
            }
        }
        
        $this->generate($world, $chunk_x, $chunk_z, $piece);
    }
    
    protected function generate(ChunkManager $level, int $chunkX, int $chunkZ, ScatteredStructurePiece $piece): void {
        $random = new Random(0xdeadbeef ^ ($chunkX << 8) ^ $chunkZ ^ $level->getSeed());
        $piece->generate($level, $random);
    }
    
    protected function canGenerate(int $chunkX, int $chunkZ, Random $random, Chunk $chunk): bool {
		$offsetX = self::regionCoordinate($chunkX);
		$offsetZ = self::regionCoordinate($chunkZ);
        
        $range = self::MAX_DISTANCE - self::MIN_DISTANCE;
        $targetX = (int)floor($offsetX) * self::MAX_DISTANCE + $random->nextBoundedInt($range);
        $targetZ = (int)floor($offsetZ) * self::MAX_DISTANCE + $random->nextBoundedInt($range);
        
        return $targetX === $chunkX && $targetZ === $chunkZ;
    }

	private static function regionCoordinate(int $chunk) : int{
		return (int) floor($chunk / self::MAX_DISTANCE);
	}
    
    protected function getStart(int $chunkX, int $chunkZ): Vector3 {
        return new Vector3($chunkX << 4, 64, $chunkZ << 4);
    }
    
    abstract protected function getPiece(int $chunkX, int $chunkZ): ScatteredStructurePiece;
}
