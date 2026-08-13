<?php

declare(strict_types=1);

namespace pocketmine\level\generator\populator\nether\structure;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\populator\Populator;
use pocketmine\level\generator\structure\BoundingBox;
use pocketmine\level\generator\structure\nether\fortress\NetherBridgeStart;
use pocketmine\level\generator\structure\StructureStart;
use pocketmine\utils\Random;

class NetherFortressPopulator implements Populator {

    public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void {
        $gx = $chunk_x >> 4;
        $gz = $chunk_z >> 4;
        $seed = $world->getSeed();
        
        $random->setSeed($gx ^ ($gz << 4) ^ $seed);
        $random->nextInt();
        
        if ($random->nextBoundedInt(3) !== (0x51d8e999 & 3)) {
            return;
        }
        
        $offsetX = 4 + $random->nextBoundedInt(8);
        $offsetZ = 4 + $random->nextBoundedInt(8);
        
        if ($chunk_x !== ($gx << 4) + $offsetX || $chunk_z !== ($gz << 4) + $offsetZ) {
            return;
        }
        
        $random->setSeed($seed);
        $r1 = $random->nextInt();
        $r2 = $random->nextInt();
        
        $start = new NetherFortressStart($world, $chunk_x, $chunk_z);
        $start->generatePieces($world, $chunk_x, $chunk_z);
        
        if (!$start->isValid()) {
            return;
        }
        
        $boundingBox = $start->getBoundingBox();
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

		$x = $chunk_x << 4;
		$z = $chunk_z << 4;
		$start->postProcess($world, $random, $boundingBox, $chunk_x, $chunk_z);
    }
}

class NetherFortressStart extends StructureStart {
    
    public function __construct(ChunkManager $level, int $chunkX, int $chunkZ) {
        parent::__construct($level, $chunkX, $chunkZ);
    }
    
    public function generatePieces(ChunkManager $level, int $chunkX, int $chunkZ): void {
        $start = new NetherBridgeStart($this->random, ($chunkX << 4) + 2, ($chunkZ << 4) + 2);
        $this->pieces[] = $start;
        $start->addChildren($start, $this->pieces, $this->random);
        
        $pendingChildren = &$start->pendingChildren;
        while (!empty($pendingChildren)) {
            $index = $this->random->nextBoundedInt(count($pendingChildren));
            $child = $pendingChildren[$index];
            array_splice($pendingChildren, $index, 1);
            $child->addChildren($start, $this->pieces, $this->random);
        }
        
        $this->calculateBoundingBox();
        $this->moveInsideHeights($this->random, 48, 70);
    }
    
    public function getType(): string {
        return "Fortress";
    }
}