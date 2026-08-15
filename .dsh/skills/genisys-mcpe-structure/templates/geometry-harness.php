<?php

declare(strict_types=1);

/**
 * 几何测试台（Geometry harness）— 府邸版，供新结构参考改造。
 *
 * 用法: php geometry-harness.php <serverRoot> [javarefFile] [seed] [label]
 *   <serverRoot>  = 服务端根目录（含 src/pocketmine/PocketMine.php，如 ...\vanillarals1.1大肥鱼版本）
 *   [javarefFile] = 可选，java.util.Random 参考输出文件（本服务端已删除 JavaRandom，此段自动跳过）
 *   [seed]/[label]= 可选种子与标签（跑 30 个种子做批量验证）
 *
 * 原理：加载服务端自身的 ClassLoader，用固定种子生成完整布局，逐块通过
 * MansionTemplate::place 放进体素网格，再检查结构对齐不变量：
 *   1. 所有落盘方块都在部件包围盒内（检测旋转/镜像/包围盒错位）
 *   2. 外墙环是一个连通分量（检测墙部件错位）
 *   3. 每个房屋网格单元在基准层有实体地板（检测房间偏移表错位）
 *   4. 入口部件与外墙环相接（检测入口锚点错位）
 *   5. （可选）JavaRandom 与 java.util.Random 序列一致性
 *
 * 新结构改造点：换掉 MansionLayout/MansionGrid/MansionTemplate 的引用，并把检查 2/3/4
 * 换成新结构自己的不变量；检查 1（块∈包围盒）对所有 NBT 模板结构通用，务必保留。
 * 跑法建议：同一脚本分别对“修复前目录”和“修复后目录”跑多种子，输出 FAIL 计数对比。
 */

if($argc < 2){
	fwrite(STDERR, "usage: php geometry-harness.php <serverRoot> [javarefFile] [seed] [label]\n");
	exit(2);
}

$root = rtrim($argv[1], '/\\') . DIRECTORY_SEPARATOR;
$seed = isset($argv[3]) ? (int) $argv[3] : 123456789;
$label = isset($argv[4]) ? $argv[4] : ('seed ' . $seed);
if(!is_file($root . 'src/spl/ClassLoader.php')){
	fwrite(STDERR, "server root not found: $root\n");
	exit(2);
}

define('pocketmine\PATH', $root);
define('pocketmine\RESOURCE_PATH', $root . 'src' . DIRECTORY_SEPARATOR . 'pocketmine' . DIRECTORY_SEPARATOR . 'resources' . DIRECTORY_SEPARATOR);
require_once($root . 'src/spl/ClassLoader.php');
require_once($root . 'src/spl/BaseClassLoader.php');
$loader = new \BaseClassLoader();
$loader->addPath($root . 'src');
$loader->addPath($root . 'src' . DIRECTORY_SEPARATOR . 'spl');
$loader->register(true);

use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\structure\overworld\mansion\MansionGrid;
use pocketmine\level\generator\structure\overworld\mansion\MansionLayout;
use pocketmine\level\generator\structure\overworld\mansion\MansionTemplate;
use pocketmine\utils\Random;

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

$failures = 0;
$checks = 0;
function check(bool $ok, string $label) : void{
	global $failures, $checks;
	++$checks;
	echo ($ok ? "[PASS] " : "[FAIL] ") . $label . "\n";
	if(!$ok) ++$failures;
}

// 注意：本服务端已删除 JavaRandom（保留 MCPE 原生 XorShift128），此段自动跳过。
$hasJavaRandom = is_file($root . 'src/pocketmine/level/generator/structure/overworld/mansion/JavaRandom.php');

if($hasJavaRandom && isset($argv[2]) && is_file($argv[2])){
	require_once($root . 'src/pocketmine/level/generator/structure/overworld/mansion/JavaRandom.php');
	$javaRandomClass = 'pocketmine\level\generator\structure\overworld\mansion\JavaRandom';
	$ref = preg_split('/\s+/', trim(file_get_contents($argv[2])));
	$r = new $javaRandomClass(123456789);
	$bounds = [4, 60, 5, 9, 2, 8, 7, 3];
	$match = true;
	for($i = 0; $i < 30; ++$i){
		switch($i % 3){
			case 0: $got = (string) $r->nextInt(); break;
			case 1: $got = (string) $r->nextBoundedInt($bounds[$i % count($bounds)]); break;
			default: $got = $r->nextBoolean() ? "true" : "false";
		}
		if($got !== $ref[$i]){
			$match = false;
			echo "  mismatch at #$i: php=$got java={$ref[$i]}\n";
			break;
		}
	}
	check($match, "JavaRandom matches java.util.Random for seed 123456789 (30 draws)");
}

// ---------------- layout + placement ----------------
$originX = 100;
$originY = 80;
$originZ = 100;
$random = new Random($seed);
$rotation = $random->nextBoundedInt(4);
$grid = new MansionGrid($random);
$pieces = (new MansionLayout($random))->create($originX, $originY, $originZ, $rotation, $grid);
echo "rotation=$rotation pieces=" . count($pieces) . " ($label)\n";

$world = new VoxelWorld(1);
$pieceInfo = [];
$hasPieceBox = false;
foreach($pieces as $p){
	$tpl = MansionTemplate::load($p[0]);
	if(method_exists($tpl, 'pieceBox')) $hasPieceBox = true;
}
foreach($pieces as [$name, $x, $y, $z, $rot, $mirror]){
	$tpl = MansionTemplate::load($name);
	if($hasPieceBox){
		[$x0, $z0, $x1, $z1] = $tpl->pieceBox($x, $z, $rot, $mirror);
	}else{
		$x0 = $x; $z0 = $z; $x1 = $x; $z1 = $z;
	}
	$pieceInfo[] = [$name, $x, $y, $z, $x0, $z0, $x1, $z1];
}
for($cx = -8; $cx <= 16; ++$cx){
	for($cz = -8; $cz <= 16; ++$cz){
		foreach($pieces as [$name, $x, $y, $z, $rot, $mirror]){
			$tpl = MansionTemplate::load($name);
			if(!$tpl->intersectsChunk($x, $z, $rot, $cx, $cz, $mirror)) continue;
			$tpl->place($world, $x, $y, $z, $rot, $cx, $cz, $mirror);
		}
	}
}
$voxel = $world->getVoxel();
echo "placedBlocks=" . count($voxel) . "\n";

// check 1: every placed block inside piece bounding boxes (Y approximated as [y, y+30] superset)
if($hasPieceBox){
	$bad = 0;
	foreach($voxel as $key => $id){
		[$bx, $by, $bz] = array_map('intval', explode(':', $key));
		$inside = false;
		foreach($pieceInfo as [$name, $x, $y, $z, $x0, $z0, $x1, $z1]){
			if($bx >= $x0 && $bx <= $x1 && $bz >= $z0 && $bz <= $z1 && $by >= $y && $by <= $y + 30){ $inside = true; break; }
		}
		if(!$inside) ++$bad;
	}
	check($bad === 0, "all placed blocks inside piece bounding boxes (violations: $bad)");
}

// check 2: wall ring connected
$wallCells = [];
$wallPieces = [];
$entranceBoxes = [];
foreach($pieceInfo as [$name, $x, $y, $z, $x0, $z0, $x1, $z1]){
	if(in_array($name, ["wall_flat", "wall_corner", "wall_window"], true)){
		for($bx = $x0; $bx <= $x1; ++$bx) for($by = $y; $by <= $y + 30; ++$by) for($bz = $z0; $bz <= $z1; ++$bz) $wallCells[$bx . ":" . $by . ":" . $bz] = true;
		$wallPieces[] = [$x0, $z0, $x1, $z1];
	}
	if($name === "entrance") $entranceBoxes[] = [$x0, $z0, $x1, $z1];
}
if(count($wallCells) > 0){
	$first = array_key_first($wallCells);
	$queue = [$first];
	$visited = [$first => true];
	$head = 0;
	$directions = [[1, 0, 0], [-1, 0, 0], [0, 1, 0], [0, -1, 0], [0, 0, 1], [0, 0, -1]];
	while($head < count($queue)){
		$cur = $queue[$head++];
		[$x, $y, $z] = array_map('intval', explode(':', $cur));
		foreach($directions as [$dx, $dy, $dz]){
			$n = ($x + $dx) . ":" . ($y + $dy) . ":" . ($z + $dz);
			if(isset($wallCells[$n]) && !isset($visited[$n])){ $visited[$n] = true; $queue[] = $n; }
		}
	}
	check(count($visited) === count($wallCells), "outer wall ring is one connected component (" . count($visited) . "/" . count($wallCells) . " cells)");
}else{
	check(false, "outer wall ring is one connected component (no wall pieces!)");
}

// check 3: floor coverage of house cells at base level
$cellPos = function(int $originX, int $originZ, int $rotation, int $x, int $z) : array{
	$off = function(int $x, int $z, int $rot, int $dir, int $dist) : array{
		$dir = ($dir + $rot) & 3;
		[$dx, $dz] = match($dir){ 0 => [0, 1], 1 => [-1, 0], 2 => [0, -1], 3 => [1, 0] };
		return [$x + $dx * $dist, $z + $dz * $dist];
	};
	[$px, $pz] = $off($originX, $originZ, $rotation, 0, 8 + ($z - 5) * 8);
	return $off($px, $pz, $rotation, 3, ($x - 8) * 8);
};
$covered = 0;
$totalCells = 0;
$floorY = $originY;
$uncovered = [];
$boxOff = [
	0 => [0, 0, 6, 6],
	1 => [-6, 0, 0, 6],
	2 => [-6, -6, 0, 0],
	3 => [0, -6, 6, 0]
];
for($gz = 0; $gz < 11; ++$gz){
	for($gx = 0; $gx < 11; ++$gx){
		if(!MansionGrid::isHouse($grid->getBaseGrid(), $gx, $gz)) continue;
		++$totalCells;
		[$cx0, $cz0] = $cellPos($originX, $originZ, $rotation, $gx, $gz);
		[$dx0, $dz0, $dx1, $dz1] = $boxOff[$rotation & 3];
		$solid = 0;
		for($dx = $dx0; $dx <= $dx1; ++$dx) for($dz = $dz0; $dz <= $dz1; ++$dz) if($world->getBlockIdAt($cx0 + $dx, $floorY, $cz0 + $dz) !== 0) ++$solid;
		if($solid >= 20){
			++$covered;
		}else{
			$uncovered[] = "($gx,$gz) layout=" . $grid->getBaseGrid()->get($gx, $gz) . " room=" . ($grid->getFloorRooms(0)->get($gx, $gz) & 0xfffff) . " solid=$solid";
		}
	}
}
if(count($uncovered) > 0) echo "  uncovered cells:\n    " . implode("\n    ", $uncovered) . "\n";
check($covered === $totalCells, "floor coverage of house cells at base level ($covered/$totalCells cells)");

// check 4: entrance connects to the wall ring
$entranceOk = false;
foreach($entranceBoxes as [$ex0, $ez0, $ex1, $ez1]){
	foreach($wallPieces as [$wx0, $wz0, $wx1, $wz1]){
		if($ex0 - 1 <= $wx1 && $ex1 + 1 >= $wx0 && $ez0 - 1 <= $wz1 && $ez1 + 1 >= $wz0){ $entranceOk = true; break 2; }
	}
}
check($entranceOk, "entrance piece connects to the outer wall ring");

echo "---\n";
echo ($failures === 0 ? "ALL CHECKS PASSED" : "$failures CHECKS FAILED") . " (total $checks)\n";
exit($failures === 0 ? 0 : 1);
