---
name: genisys-mcpe-structure
description: 为 VanillaRals MCPE 1.1 服务端（Genisys/PocketMine PHP8 分支）新增或修复世界结构生成：NBT 模板结构的旋转/镜像/包围盒几何、布局部件偏移、结构填充器接入，以及几何测试台与无头 PHAR 探针验证。涉及林地府邸等结构的生成、对齐、部件拼接任务时先读本 skill。
whenToUse: 任务要求给 E:\Minecraft\mc_server\旧版本服务端 下的 VanillaRals 1.1（MCPE 1.1 / 协议 113 / PHP 8.0 ZTS）服务端新增结构、修复结构生成对齐/错位，或改动 level\generator\structure 与 populator\overworld\structure 相关代码时使用。
---

# 为 Genisys/MCPE 1.1 服务端新增或修复世界结构

本 skill 沉淀自"林地府邸结构生成完全不对齐"的修复全过程（2026-08-15，549 部件 / 101760 方块
无头逐块验证 100% 通过）。新结构（女巫小屋、末地船、新模板建筑……）按同样方法接入即可。

## 硬约束（违反会破坏交付）

1. 目标引擎是 PocketMine/Genisys **MCPE 1.1**（协议 113，PHP 8.0 ZTS，`bin\php\php.exe`），不是 Java 版。
   Java 1.11/1.12 的 WoodlandMansion 等只作**几何参考**；"与 Java 完全一致"从来不是正确性标准。
2. 参考目录 `vanillarals1.1rebuild` 只读、禁止修改；所有改动落在交付目录 `vanillarals1.1大肥鱼版本`。
3. 只改几何相关：模板旋转/镜像/锚点/包围盒、布局部件偏移、网格中直接影响部件拼接方向的部分。
   不要动：结构分布算法、区域选择、世界种子混合、MCPE 原生 RNG 行为、与几何无关的填充器行为、
   以及既有特性（恶魂优化等）。
4. 随机数保持 `pocketmine\utils\Random`（XorShift128）。不要为了"对齐 Java"引入 java.util.Random 仿真类。
5. 交付目录不含玩家/地图/世界数据：测试后必须删除 `worlds\*`、`maps\idcounts.dat`、探针插件、
   测试日志，并还原 `server.properties`（临时 level-seed 等）。
6. 每个改动文件都过 `bin\php\php.exe -l <file>`。

## 代码地图

- 结构部件/布局/模板类：`src\pocketmine\level\generator\structure\overworld\<结构名>\`
- 结构填充器：`src\pocketmine\level\generator\populator\overworld\structure\`
- 注册点：`src\pocketmine\level\generator\OverworldGenerator.php` 构造器 → `$this->structurePopulators` 数组
- NBT 模板：`resources\structures\<结构名>\*.nbt`（BIG_ENDIAN；含 size/palette/blocks；带 nbt 元数据的方块是数据标记）
- 运行时：`bin\php\php.exe -c bin\php src\pocketmine\PocketMine.php --no-wizard`；正式启动用 `start.cmd`

### 区块生成管线（务必理解，探针靠它）

```
Level::getChunk(x,z,true)  ← 只建“空区块”，不生成地形！
Level::generateChunk()     → 异步 GenerationTask（worker 线程跑 generator->generateChunk）
                           → onCompletion: Level::generateChunkCallback → setChunk
PopulationTask             → generator->populateChunk（植物/矿/装饰等）
                           → 完成后 generateChunkCallback → queueStructurePopulation
Level::doTick              → processStructurePopulationQueue
                           → generatorInstance->populateStructure(chunkX, chunkZ)
                           → 逐个 structurePopulators[i]->populate($level, $random, $chunkX, $chunkZ, $chunk)
```

## 模板几何核心约定（府邸修复沉淀的结论）

- 旋转是**负坐标**约定：CW90 (x,z)→(-z,x)；CCW90 (z,-x)；180 (-x,-z)。
  部件坐标是**原点锚点**，不是最小角；用最小角锚点会让旋转部件整体平移（府邸错位的根因就是 +7/+7）。
- 镜像：LEFT_RIGHT 翻转 z；FRONT_BACK 翻转 x；顺序是先镜像、后旋转。
- 包围盒复刻 `StructureComponent#setComponentTemplateBox`（**含镜像偏移**）；
  区块相交判断必须用同一个包围盒，不能手写另一套。
- 方块状态随旋转/镜像完整转换：楼梯、圆木、门、火把、梯子、箱子、藤蔓、旗帜、拉杆、
  栅栏门、铁砧、南瓜、铁轨等；结构方块(id 252)是数据标记，永不落盘。
- `place()` 返回数据标记时携带**部件旋转**（5 元组 [marker,x,y,z,rotation]），
  供箱子朝向等后处理按旋转映射。
- 布局部件表细节（以府邸为例）：1x2 addRoom 分支表按 **(门, 对门)** 成对理解
  （第 5 参是门、第 4 参是对门，反序读会整个错位）；`carpet_north`/`carpet_east` 在 y+1，
  `carpet_south`/`carpet_west` 在 y；`createFloor` 是两遍（先走廊/地毯，再墙与房间）。
- MansionGrid 方向序 [SOUTH, WEST, NORTH, EAST]（索引 0..3，UP=4）是 MCPE 原行为；
  别为了"对齐 Java"改它——方向索引本身没写错。

## 新增/修复结构的标准流程

1. **圈定范围**：只列几何相关文件；分布/RNG 相关一律不改，并明确写进交付说明。
2. **Java 参考（如适用）**：Vineflower/CFR 反编译 + `javap -c -p` 字节码为准
   （反编译器互相矛盾时信字节码）；只用它回答几何问题。
3. **改模板类**：旋转/镜像/包围盒/方块状态转换 + place() 返回带旋转的数据标记。
4. **改布局/部件**：偏移表、墙遍历、屋顶、门朝向等，全部按原版几何坐标。
5. **填充器接入**：`intersectsChunk`/`place` 传入镜像参数；按部件包围盒做相交判断；
   地基只填部件覆盖的列；在 `OverworldGenerator` 的 `structurePopulators` 注册。
6. **几何测试台**（`templates/geometry-harness.php`）：多种子跑不变量检查
   （块∈包围盒 / 墙环连通 / 地板覆盖 / 入口连通；新结构换成自己的不变量），
   同一脚本跑"修复前 vs 修复后"证明改善。
7. **无头真机验证**（`templates/headless-probe/`）：PHAR 探针走真实 `populateStructure`
   流程，逐方块对比实际落盘与模板引擎期望；0 不匹配才算过。
8. **清理 + 文档**：删除全部测试痕迹（见硬约束 5），写 `UPDATE-yyyy-mm-dd.md`。

## 无头验证探针的正确姿势（血泪教训）

- Genisys **只加载 PHAR**，文件夹插件被忽略；phar 内插件类必须放在 `src\<命名空间>\`
  路径（plugin.yml 的 `main:` 映射到 src/）。文件夹只当源码，改完必须重建 phar。
- 重建 phar 前先 `@unlink` 旧文件：`new Phar()` 对已存在的包是"打开并往里加"，
  旧版 Main.php 会残留并被加载（症状：日志版本号是新的、行为是旧的）。
- 探针生成地形必须 `$level->generateChunk($cx, $cz, true)`；`getChunk(...,true)` 只造空区块，
  症状是 `ready=0/N` 永远不动、最终 TIMEOUT。
- 等待期间每个 tick 用 `$level->getChunk($cx,$cz,true)` 摸一遍区块，取消 unload 请求。
- 全部 `isGenerated()` 后再强制 `ROOFED_FOREST` 生物群系 + 手动 `populateStructure()`
  （与 tick 队列是同一个入口）；若同时开了异步 PopulationTask，等人口全部结束再手工放置，
  否则 worker 写回会覆盖手工放置的方块。
- 验证：反射读 `OverworldGenerator::structurePopulators` → 填充器 `layouts` 属性取得实际布局；
  用同一模板引擎把同一批部件放进 VoxelWorld，比较 `$level->getBlockIdAt` 与期望 id
  （只比期望块，忽略世界里多余块）。
- 收尾：杀干净 php 进程 → 还原 `server.properties` → 删 `worlds\*`、`maps\idcounts.dat`、
  探针 phar/文件夹、测试日志 → 核对交付目录为空数据目录。

## 坑清单

- PowerShell 传参：`& php harness.php "" 42` 会把空串参数吞掉导致 argv 错位 → 用占位路径传参。
- Java `>` 重定向输出是 UTF-16LE，PHP `file()` 直读乱码 → `mb_convert_encoding` 后再解析。
- `Random::nextBoundedInt(4)` 的幂次界路径用高位 `(bound*v)>>31`（等价 `v>>29`），不是 `v%bound`。
- phar 打包：`php -d phar.readonly=0 buildphar.php <folder> <out.phar>`。
- 全目录回归：`git diff --no-index --name-only -- <rebuild>\src <deliver>\src` 必须只列出预期文件；
  `MansionGrid.php` 这类被反复改又还原的文件要与参考目录逐字节一致。

## 验收标准（每项都要过）

1. PHP 语法全过（`php -l`）。
2. 几何测试台多种子通过，所有部件接口对齐。
3. 无不合理重叠/缺口（测试台不变量 + 无头逐块对比）。
4. 真实 PocketMine 无头生成成功（探针 PASS：期望方块 0 不匹配）。
5. 未修改无关行为：`src` 全目录与参考目录差异只含预期文件。

## 模板文件（本 skill 目录 templates/）

- `geometry-harness.php` — 几何测试台（当前是府邸版 4 类不变量，新结构替换不变量即可；
  JavaRandom 校验段会自动跳过，因为该类已删除）。
- `headless-probe/Main.php` + `headless-probe/plugin.yml` — 无头验证探针（本次跑通的最终版，
  按文件头注释改造为其他结构）。
- `buildphar.php` — phar 打包脚本（`php -d phar.readonly=0 buildphar.php <folder> <out.phar>`）。

## 本 skill 安装位置

- 用户级（本机所有会话自动可见）：`C:\Users\ThinkPad\.dsh\skills\genisys-mcpe-structure\`
- 项目级副本（随交付目录一起分发）：`<交付目录>\.dsh\skills\genisys-mcpe-structure\`
