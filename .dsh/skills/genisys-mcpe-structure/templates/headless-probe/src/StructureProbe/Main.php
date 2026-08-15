<?php

declare(strict_types=1);

namespace StructureProbe;

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\biome\BiomeIds;
use pocketmine\level\generator\OverworldGenerator;
use pocketmine\level\generator\populator\overworld\structure\WoodlandMansionPopulator;
use pocketmine\level\generator\structure\overworld\mansion\MansionTemplate;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\PluginTask;

/**
 * 无头结构验证探针骨架（府邸版，本次跑通 PASS 的最终代码）。
 *
 * 新结构改造点：
 *   - 第 1 步的候选点公式换成新结构的分布公式（或直接指定目标区块）；
 *   - biome 强制与 populateStructure 调用保持；
 *   - verify() 中读取实际布局的反射路径换成新结构的填充器/布局属性；
 *   - 期望体素仍用同一模板引擎 place() 构建，限制在真正跑了 populateStructure 的区块集合内。
 *
 * 打包（Genisys 只加载 PHAR）：
 *   php -d phar.readonly=0 buildphar.php <含本文件的文件夹> <plugins\StructureProbe.phar>
 *   注意 plugin.yml 的 main 映射到 src/ 目录，本文件必须位于 <文件夹>\src\StructureProbe\Main.php。
 *
 * 运行：把 phar 放进交付目录 plugins\，改 server.properties 的 level-seed（测完必须还原），
 * 用 bin\php\php.exe -c bin\php src\pocketmine\PocketMine.php --no-wizard --disable-ansi 无头启动，
 * 在日志里看 STRUCTURE_PROBE_RESULT，PASS 后服务器自动 shutdown。
 */
final class Main extends PluginBase{
	private int $tick = 0;
	private int $phase = 0;
	private int $waitTicks = 0;
	private int $settleTicks = 0;
	private int $tx = 0;
	private int $tz = 0;
	/** @var array<string, bool> 探针生成并跑过 populateStructure 的区块集合 */
	private array $area = [];

	public function onEnable(){
		$this->getServer()->getScheduler()->scheduleRepeatingTask(new ProbeTask($this), 1);
	}

	public function tick() : void{
		if(++$this->tick < 20) return;
		$level = $this->getServer()->getDefaultLevel();
		if(!($level->getGeneratorInstance() instanceof OverworldGenerator)){
			$this->finish("SKIP not_overworld", 0, 0, 0);
			return;
		}
		switch($this->phase){
			case 0:
				// 关键：getChunk(...,true) 只会造空区块；必须 generateChunk 走异步生成队列
				[$this->tx, $this->tz] = WoodlandMansionPopulator::candidate($level->getSeed(), 0, 0);
				// 填充器只处理距离目标 <=6 的区块，这里多生成一圈保险
				for($cx = $this->tx - 7; $cx <= $this->tx + 7; ++$cx){
					for($cz = $this->tz - 7; $cz <= $this->tz + 7; ++$cz){
						$this->area["$cx:$cz"] = true;
						$level->generateChunk($cx, $cz, true);
					}
				}
				$this->getLogger()->info("STRUCTURE_PROBE target=" . $this->tx . "," . $this->tz . " seed=" . $level->getSeed() . " chunks=" . count($this->area));
				$this->phase = 1;
				return;
			case 1:
				++$this->waitTicks;
				$ready = 0;
				$allGenerated = true;
				foreach(array_keys($this->area) as $key){
					[$cx, $cz] = array_map('intval', explode(':', $key));
					// 每个 tick 摸一次区块，取消 unload 请求
					$chunk = $level->getChunk($cx, $cz, true);
					if($chunk !== null && $chunk->isGenerated()){
						++$ready;
					}else{
						$allGenerated = false;
						$level->generateChunk($cx, $cz, true);
					}
				}
				if($this->waitTicks % 200 === 0){
					$this->getLogger()->info("STRUCTURE_PROBE progress ready=$ready/" . count($this->area));
				}
				if(!$allGenerated){
					if($this->waitTicks > 10800){
						$this->finish("TIMEOUT waiting for chunks ready=$ready", 0, 0, 0);
						return;
					}
					return;
				}
				// 等最后的 generateChunkCallback 落定
				if(++$this->settleTicks < 10) return;
				foreach(array_keys($this->area) as $key){
					[$cx, $cz] = array_map('intval', explode(':', $key));
					$level->getChunk($cx, $cz, true);
				}
				// 强制府邸生物群系，让真实填充器流程放行
				$originChunk = $level->getChunk($this->tx, $this->tz);
				if($originChunk === null){
					$this->finish("FAIL origin chunk missing", 0, 0, 0);
					return;
				}
				for($x = 0; $x < 16; ++$x){
					for($z = 0; $z < 16; ++$z){
						$originChunk->setBiomeId($x, $z, BiomeIds::ROOFED_FOREST);
					}
				}
				// 与 tick 队列完全相同的结构人口入口
				foreach(array_keys($this->area) as $key){
					[$cx, $cz] = array_map('intval', explode(':', $key));
					$level->getGeneratorInstance()->populateStructure($cx, $cz);
				}
				$this->getLogger()->info("STRUCTURE_PROBE structure pass done");
				$this->phase = 2;
				return;
			case 2:
				$this->verify($level);
				return;
		}
	}

	private function verify($level) : void{
		$generator = $level->getGeneratorInstance();
		$ref = new \ReflectionProperty(OverworldGenerator::class, "structurePopulators");
		$ref->setAccessible(true);
		$populators = $ref->getValue($generator);
		$mansion = null;
		foreach($populators as $p){
			if($p instanceof WoodlandMansionPopulator) $mansion = $p;
		}
		if($mansion === null){
			$this->finish("FAIL no populator", 0, 0, 0);
			return;
		}
		$layoutRef = new \ReflectionProperty(WoodlandMansionPopulator::class, "layouts");
		$layoutRef->setAccessible(true);
		$layouts = $layoutRef->getValue($mansion);
		$pieces = $layouts[$this->tx . ":" . $this->tz] ?? null;
		if($pieces === null || $pieces === []){
			$this->finish("FAIL no layout generated", 0, 0, 0);
			return;
		}
		// 用同一模板引擎构建期望体素，限制在真正跑了 populateStructure 的区块集合内
		$voxel = new VoxelWorld(1);
		$pieceCount = count($pieces);
		foreach($pieces as [$name, $x, $y, $z, $rotation, $mirror]){
			$template = MansionTemplate::load($name);
			[$x0, $z0, $x1, $z1] = $template->pieceBox($x, $z, $rotation, $mirror);
			for($cx = $x0 >> 4; $cx <= $x1 >> 4; ++$cx){
				for($cz = $z0 >> 4; $cz <= $z1 >> 4; ++$cz){
					if(!isset($this->area["$cx:$cz"])) continue;
					if(!$template->intersectsChunk($x, $z, $rotation, $cx, $cz, $mirror)) continue;
					$template->place($voxel, $x, $y, $z, $rotation, $cx, $cz, $mirror);
				}
			}
		}
		$blocks = $voxel->getVoxel();
		$total = count($blocks);
		$matched = 0;
		$mismatch = 0;
		$examples = [];
		foreach($blocks as $key => $id){
			[$bx, $by, $bz] = array_map('intval', explode(':', $key));
			$worldId = $level->getBlockIdAt($bx, $by, $bz);
			if($worldId === $id){
				++$matched;
			}else{
				++$mismatch;
				if(count($examples) < 8) $examples[] = "($bx,$by,$bz) want=$id got=$worldId";
			}
		}
		$ratio = $total > 0 ? round(100 * $matched / $total, 2) : 0.0;
		$status = $mismatch === 0 ? "PASS" : "FAIL";
		$this->getLogger()->info("STRUCTURE_PROBE_RESULT status=$status pieces=$pieceCount expected_blocks=$total matched=$matched mismatch=$mismatch ratio=$ratio%");
		foreach($examples as $e) $this->getLogger()->info("STRUCTURE_PROBE_MISMATCH $e");
		file_put_contents($this->getServer()->getDataPath() . "structure_probe.txt", json_encode([
			"status" => $status, "pieces" => $pieceCount, "expected_blocks" => $total,
			"matched" => $matched, "mismatch" => $mismatch, "ratio" => $ratio,
			"examples" => $examples
		], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
		$this->finish($status, $pieceCount, $matched, $mismatch);
	}

	private function finish(string $status, int $pieces, int $matched, int $mismatch) : void{
		$this->getLogger()->info("STRUCTURE_PROBE_DONE status=$status pieces=$pieces matched=$matched mismatch=$mismatch");
		$this->getServer()->shutdown(false, "structure probe: $status");
	}
}

final class VoxelWorld implements ChunkManager{
	private $voxel = [];
	private $seed;

	public function __construct(int $seed){ $this->seed = $seed; }

	public function getBlockIdAt(int $x, int $y, int $z) : int{ return $this->voxel[$x . ":" . $y . ":" . $z] ?? 0; }
	public function setBlockIdAt(int $x, int $y, int $z, int $id){ $this->voxel[$x . ":" . $y . ":" . $z] = $id; }
	public function getBlockDataAt(int $x, int $y, int $z) : int{ return 0; }
	public function setBlockDataAt(int $x, int $y, int $z, int $data){}
	public function getBlockLightAt(int $x, int $y, int $z) : int{ return 0; }
	public function updateBlockLight(int $x, int $y, int $z){}
	public function setBlockLightAt(int $x, int $y, int $z, int $level){}
	public function getChunk(int $chunkX, int $chunkZ){ return null; }
	public function setChunk(int $chunkX, int $chunkZ, Chunk $chunk = null){}
	public function getSeed(){ return $this->seed; }
	public function getVoxel() : array{ return $this->voxel; }
}

final class ProbeTask extends PluginTask{
	public function onRun($currentTick){ $this->getOwner()->tick(); }
}
