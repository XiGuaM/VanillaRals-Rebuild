# VanillaRals 1.1 Rebuild

这是面向 MCPE 1.1（协议 113）的 PHP 8 可运行重建版。原始 `GenisysPro.phar` 仅作上游参考，实际启动的是已修复 PHP 8 兼容问题的源码。

## 已实施的优化和修复

- 修复离线 LoginPacket 解析可能进入无限循环、占满主线程的问题。
- 修复 `Human::getAbsorption()` 在 PHP 8 下的返回类型崩溃。
- RakNet MTU 从错误的 300 恢复为 1464，显著减少区块大包的分片数。
- 生物空气值仍每 tick 计算，但网络元数据同步降为每 5 tick 一次；不改变溺水、呼吸或伤害机制。
- 视距为 6，区块 tick 半径为 2，并启用异步区块序列化和异步压缩。
- 区块生成/填充队列从 2/1 提高到 4/2，用于快速跑图，同时避免一次积压过多任务。
- 禁用动态世界 tick 降频。它会在区块加载尖峰后把整个世界降到每 2–4 tick 才更新，导致实体重力、击退和 AI 呈现慢动作，但 TPS 指标仍虚假地显示 20。
- 自动保存周期改为 10 分钟，减少周期性磁盘卡顿。
- 天气、下界、末地、饥饿、经验、生物和原版世界逻辑均保留。红石依照原 VanillaRals 配置保持关闭。
- PhysToy 放在 `plugins_disabled`；它生成的高频物理实体是持续负载来源，需要时可手动移回 `plugins`。
- 修复林地府邸结构生成完全不对齐：模板按原版负坐标旋转 + 镜像约定放置，包围盒复刻 `setComponentTemplateBox`，布局部件偏移表（1x1/1x2/2x2、屋顶、地毯、门朝向）按原版几何校正。仅改 `MansionTemplate.php`、`MansionLayout.php`、`WoodlandMansionPopulator.php` 三个文件，结构分布、种子混合、MCPE 原生 RNG（`pocketmine\utils\Random`）与恶魂优化均未改动。详见 `UPDATE-2026-08-15.md`。

## 启动与诊断

双击 `start.cmd` 启动，正常关服请输入 `stop`。卡顿时可在控制台输入 `status`，关注 TPS 和 Tick Usage。

本目录只分发功能实现：`benchmark` 模拟客户端/压测探针、测试世界与玩家数据均不随目录分发。正式 `plugins` 目录中也没有这些测试插件。

PHP 8.5 不能直接替换：当前运行时包含与 PHP 8.0 ZTS ABI 绑定的 pthreads、LevelDB、chunkutils2 等扩展。JIT 建议只做真实服务器 A/B，不根据 `var_dump` 微基准盲目开启。
