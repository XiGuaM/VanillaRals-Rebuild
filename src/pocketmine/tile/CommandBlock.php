<?php

declare(strict_types=1);

namespace pocketmine\tile;

use pocketmine\block\ChainCommandBlock;
use pocketmine\block\CommandBlock as BlockCommandBlock;
use pocketmine\block\RepeatingCommandBlock;
use pocketmine\command\CommandSender;
use pocketmine\event\TextContainer;
use pocketmine\event\TranslationContainer;
use pocketmine\event\inventory\CommandBlockExecuteEvent;
use pocketmine\inventory\CommandBlockInventory;
use pocketmine\inventory\InventoryHolder;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\LongTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\permission\PermissibleBase;
use pocketmine\permission\PermissionAttachment;
use pocketmine\plugin\Plugin;
use pocketmine\scheduler\Task;
use pocketmine\Server;
use function str_starts_with;
use function strtolower;
use function substr;
use const PHP_EOL;

class CommandBlock extends Spawnable implements CommandSender, InventoryHolder, Nameable {

	/** @var CommandBlockInventory */
	protected $inventory;
	/** @var PermissibleBase */
	protected $perm;
	/** @var int|null */
	protected $lineHeight = null;
	/** @var array */
	protected $viewers = [];

	/** @var bool */
	protected $conditionalMode = false;
	/** @var bool */
	protected $auto = false;
	/** @var string */
	protected $command = "";
	/** @var int */
	protected $lastExecution = 0;
	/** @var bool */
	protected $trackOutput = true;
	/** @var string */
	protected $lastOutput = "";
	/** @var ListTag */
	protected $lastOutputParams;
	/** @var int */
	protected $lastOutputCommandMode = 0;
	/** @var bool */
	protected $lastOutputCondionalMode = false;
	/** @var bool */
	protected $lastOutputRedstoneMode = false;
	/** @var int */
	protected $successCount = 0;
	/** @var bool */
	protected $conditionMet = false;
	/** @var bool */
	protected $powered = false;

	const MODE_NORMAL = 0;
	const MODE_REPEATING = 1;
	const MODE_CHAIN = 2;

	/**
	 * CommandBlock constructor.
	 */
	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);

		$this->perm = new PermissibleBase($this);
		$this->inventory = new CommandBlockInventory($this);
		$this->lastOutputParams = new ListTag("LastOutputParams");

		if(isset($this->namedtag->powered)){
			$this->powered = $this->namedtag->powered->getValue() === 1;
		}

		if(isset($this->namedtag->conditionalMode)){
			$this->conditionalMode = $this->namedtag->conditionalMode->getValue() === 1;
		}

		if(isset($this->namedtag->auto)){
			$this->auto = $this->namedtag->auto->getValue() === 1;
		}

		if(isset($this->namedtag->Command)){
			$this->command = $this->namedtag->Command->getValue();
		}

		if(isset($this->namedtag->LastExecution)){
			$this->lastExecution = $this->namedtag->LastExecution->getValue();
		}

		if(isset($this->namedtag->TrackOutput)){
			$this->trackOutput = $this->namedtag->TrackOutput->getValue() === 1;
		}

		if(isset($this->namedtag->LastOutput)){
			$this->lastOutput = $this->namedtag->LastOutput->getValue();
		}

		if(isset($this->namedtag->LastOutputParams)){
			$this->lastOutputParams = $this->namedtag->LastOutputParams;
		}

		if(isset($this->namedtag->LPCommandMode)){
			$this->lastOutputCommandMode = $this->namedtag->LPCommandMode->getValue();
		}

		if(isset($this->namedtag->LPCondionalMode)){
			$this->lastOutputCondionalMode = $this->namedtag->LPCondionalMode->getValue() === 1;
		}

		if(isset($this->namedtag->LPRedstoneMode)){
			$this->lastOutputRedstoneMode = $this->namedtag->LPRedstoneMode->getValue() === 1;
		}

		if(isset($this->namedtag->SuccessCount)){
			$this->successCount = $this->namedtag->SuccessCount->getValue();
		}

		if(isset($this->namedtag->conditionMet)){
			$this->conditionMet = $this->namedtag->conditionMet->getValue() === 1;
		}

		if($this->getMode() === self::MODE_REPEATING){
			$this->scheduleUpdate();
		}
	}

	public function close(){
		if($this->closed === false){
			if($this->inventory !== null){
				foreach($this->getInventory()->getViewers() as $player){
					$player->removeWindow($this->getInventory());
				}
			}
			parent::close();
		}
	}

	public function saveNBT(){
		parent::saveNBT();

		$this->namedtag->powered = new ByteTag("powered", $this->powered ? 1 : 0);
		$this->namedtag->conditionalMode = new ByteTag("conditionalMode", $this->conditionalMode ? 1 : 0);
		$this->namedtag->auto = new ByteTag("auto", $this->auto ? 1 : 0);
		$this->namedtag->Command = new StringTag("Command", $this->command);
		$this->namedtag->LastExecution = new LongTag("LastExecution", $this->lastExecution);
		$this->namedtag->TrackOutput = new ByteTag("TrackOutput", $this->trackOutput ? 1 : 0);
		$this->namedtag->LastOutput = new StringTag("LastOutput", $this->lastOutput);
		$this->namedtag->LastOutputParams = $this->lastOutputParams;
		$this->namedtag->LPCommandMode = new IntTag("LPCommandMode", $this->lastOutputCommandMode);
		$this->namedtag->LPCondionalMode = new ByteTag("LPCondionalMode", $this->lastOutputCondionalMode ? 1 : 0);
		$this->namedtag->LPRedstoneMode = new ByteTag("LPRedstoneMode", $this->lastOutputRedstoneMode ? 1 : 0);
		$this->namedtag->SuccessCount = new IntTag("SuccessCount", $this->successCount);
		$this->namedtag->conditionMet = new ByteTag("conditionMet", $this->conditionMet ? 1 : 0);
	}

	public function onUpdate() : bool{
		if($this->getMode() !== self::MODE_REPEATING){
			return false;
		}
		$this->execute();
		return true;
	}

	public function execute(int $chain = 0) : bool{
		if($this->getLastExecution() !== Server::getInstance()->getTick()){
			$this->setConditionMet();
			if($this->isConditionMet() && ($this->isAuto() || $this->isPowered())){
				$cmd = $this->getCommand();
				if($cmd !== "" && $cmd !== null){
					// 彩蛋
					if(strtolower($cmd) === "searge"){
						$this->lastOutput = "#itzlipofutzli";
						$this->successCount = 1;
					}elseif(strtolower($cmd) === "ralsei"){
						$this->lastOutput = "I hope we can be good friends! ^_^";
						$this->successCount = 1;
					}else{
						$this->lastOutput = "";

						if(str_starts_with($cmd, "/")){
							$cmd = substr($cmd, 1);
						}

                        Server::getInstance()->getPluginManager()->callEvent($ev = new CommandBlockExecuteEvent($this->getInventory(), $cmd));
                		if($ev->isCancelled()){
                			return false;
                		}

						try{
							$result = Server::getInstance()->dispatchCommand($this, $ev->getCommand());
							$this->successCount = $result ? 1 : 0;
						}catch(\Throwable $e){
							$this->successCount = 0;
							$this->lastOutput = $e->getMessage();
						}
					}

					if($this->getSuccessCount() > 0){
						$block = $this->getBlock();
						if($block instanceof BlockCommandBlock){
							$face = $block->getDamage() & 0x07;
							$sideBlock = null;

							switch($face){
								case 0:
									$sideBlock = $this->level->getBlock(new Vector3($this->x, $this->y - 1, $this->z));
									break;
								case 1:
									$sideBlock = $this->level->getBlock(new Vector3($this->x, $this->y + 1, $this->z));
									break;
								case 2:
									$sideBlock = $this->level->getBlock(new Vector3($this->x, $this->y, $this->z - 1));
									break;
								case 3:
									$sideBlock = $this->level->getBlock(new Vector3($this->x, $this->y, $this->z + 1));
									break;
								case 4:
									$sideBlock = $this->level->getBlock(new Vector3($this->x - 1, $this->y, $this->z));
									break;
								case 5:
									$sideBlock = $this->level->getBlock(new Vector3($this->x + 1, $this->y, $this->z));
									break;
							}

							if($sideBlock instanceof ChainCommandBlock){
								$tile = $this->level->getTile($sideBlock);
								if($tile instanceof CommandBlock){
									$maxChainLength = 65536;
									if($chain < $maxChainLength){
										$tile->trigger($chain + 1);
									}
								}
							}
						}
					}
				}

				$this->lastExecution = Server::getInstance()->getTick();
				$this->lastOutputCommandMode = $this->getMode();
				$this->lastOutputCondionalMode = $this->isConditional();
				$this->lastOutputRedstoneMode = !$this->isAuto();

				$this->onChanged();
			}else{
				$this->successCount = 0;
			}

			return true;
		}

		return false;
	}

	public function getMode() : int{
		$block = $this->getBlock();

		if($block instanceof RepeatingCommandBlock){
			return self::MODE_REPEATING;
		}elseif($block instanceof ChainCommandBlock){
			return self::MODE_CHAIN;
		}elseif($block instanceof BlockCommandBlock){
			return self::MODE_NORMAL;
		}

		return self::MODE_NORMAL;
	}

	/**
	 * @return CommandBlockInventory
	 */
	public function getInventory(){
		return $this->inventory;
	}

	public function getName() : string{
		return isset($this->namedtag->CustomName) ? $this->namedtag->CustomName->getValue() : "@";
	}

	/**
	 * @return bool
	 */
	public function hasName(){
		return isset($this->namedtag->CustomName);
	}

	/**
	 * @param string $str
	 */
	public function setName($str){
		if($str === ""){
			unset($this->namedtag->CustomName);
			return;
		}

		$this->namedtag->CustomName = new StringTag("CustomName", $str);
	}

	public function sendMessage($message){
		$params = [];
		if($message instanceof TranslationContainer){
			$params = $message->getParameters();
			$message = $message->getText();
		} elseif($message instanceof TextContainer){
			$message = $message->getText();
		}
		$message = Server::getInstance()->getLanguage()->translateString($message, $params);

		if($this->isTrackingOutput()){
			$this->lastOutput .= $message . PHP_EOL;
		}
	}

	public function getServer(){
		return Server::getInstance();
	}

	public function getScreenLineHeight() : int{
		return $this->lineHeight ?? 1;
	}

	public function setScreenLineHeight(int $height = null){
		if($height !== null && $height < 1){
			throw new \InvalidArgumentException("Line height must be at least 1");
		}
		$this->lineHeight = $height;
	}

	public function isPermissionSet($name) : bool{
		return $this->perm->isPermissionSet($name);
	}

	public function hasPermission($name) : bool{
		return $this->perm->hasPermission($name);
	}

	public function addAttachment(Plugin $plugin, $name = null, $value = null){
		return $this->perm->addAttachment($plugin, $name, $value);
	}

	public function removeAttachment(PermissionAttachment $attachment){
		$this->perm->removeAttachment($attachment);
	}

	public function recalculatePermissions(){
		$this->perm->recalculatePermissions();
	}

	public function getEffectivePermissions() : array{
		return $this->perm->getEffectivePermissions();
	}

	public function isPlayer() : bool{
		return false;
	}

	public function isOp() : bool{
		return true;
	}

	public function setOp($value){

	}

	public function setPowered(bool $powered = true){
		$this->powered = $powered;
		$this->onChanged();
	}

	public function isPowered() : bool{
		return $this->powered;
	}

	public function trigger(int $chain = 0) : bool{
		Server::getInstance()->getScheduler()->scheduleDelayedTask(
			new class($this, $chain) extends Task{
				public function __construct(private CommandBlock $commandBlock, private int $chain)
				{
				}

				public function onRun($currentTick){
					$this->commandBlock->execute($this->chain);
				}
			},
			1
		);
		return true;
	}

	public function getCommand() : string{
		return $this->command;
	}

	public function setCommand(string $command){
		$this->command = $command;
		$this->successCount = 0;
		$this->onChanged();
	}

	public function isAuto() : bool{
		return $this->auto;
	}

	public function setAuto(bool $auto){
		$autoed = $this->auto;
		$this->auto = $auto;
		if(!$autoed && $this->auto && !$this->powered && $this->getMode() != self::MODE_CHAIN){
			$this->setConditionMet();
		}
		$this->onChanged();
	}

	public function isConditional() : bool{
		return $this->conditionalMode;
	}

	public function setConditional(bool $conditionalMode){
		$this->conditionalMode = $conditionalMode;
		$this->setConditionMet();
		$this->onChanged();
	}

	public function isConditionMet() : bool{
		return $this->conditionMet;
	}

	public function setConditionMet() : bool{
		if($this->isConditional()){
			$block = $this->getBlock();
			if($block instanceof BlockCommandBlock){
				$face = $block->getDamage() & 0x07;
				$oppositeFace = null;

				switch($face){
					case 0: $oppositeFace = 1; break;
					case 1: $oppositeFace = 0; break;
					case 2: $oppositeFace = 3; break;
					case 3: $oppositeFace = 2; break;
					case 4: $oppositeFace = 5; break;
					case 5: $oppositeFace = 4; break;
				}
				$nextBlock = null;
				switch($oppositeFace){
					case 0:
						$nextBlock = $this->level->getBlock(new Vector3($this->x, $this->y - 1, $this->z));
						break;
					case 1:
						$nextBlock = $this->level->getBlock(new Vector3($this->x, $this->y + 1, $this->z));
						break;
					case 2:
						$nextBlock = $this->level->getBlock(new Vector3($this->x, $this->y, $this->z - 1));
						break;
					case 3:
						$nextBlock = $this->level->getBlock(new Vector3($this->x, $this->y, $this->z + 1));
						break;
					case 4:
						$nextBlock = $this->level->getBlock(new Vector3($this->x - 1, $this->y, $this->z));
						break;
					case 5:
						$nextBlock = $this->level->getBlock(new Vector3($this->x + 1, $this->y, $this->z));
						break;
				}

				if($nextBlock instanceof BlockCommandBlock){
					$tile = $this->level->getTile($nextBlock);
					if($tile instanceof CommandBlock){
						$this->conditionMet = $tile->getSuccessCount() > 0;
					}else{
						$this->conditionMet = false;
					}
				}else{
					$this->conditionMet = false;
				}
			}else{
				$this->conditionMet = false;
			}
		}else{
			$this->conditionMet = true;
		}

		$this->onChanged();
		return $this->conditionMet;
	}

	public function getSuccessCount() : int{
		return $this->successCount;
	}

	public function setSuccessCount(int $count){
		$this->successCount = $count;
		$this->onChanged();
	}

	public function getLastExecution() : int{
		return $this->lastExecution;
	}

	public function setLastExecution(int $time){
		$this->lastExecution = $time;
		$this->onChanged();
	}

	public function isTrackingOutput() : bool{
		return $this->trackOutput;
	}

	public function setTrackOutput(bool $track){
		$this->trackOutput = $track;
		$this->onChanged();
	}

	public function getLastOutput() : string{
		return $this->lastOutput;
	}

	public function setLastOutput(string $output){
		if($output === ""){
			$this->lastOutput = "";
		}else{
			$this->lastOutput = $output;
		}
		$this->onChanged();
	}

	public function getLastOutputCommandMode() : int{
		return $this->lastOutputCommandMode;
	}

	public function setLastOutputCommandMode(int $mode){
		$this->lastOutputCommandMode = $mode;
		$this->onChanged();
	}

	public function isLastOutputCondionalMode() : bool{
		return $this->lastOutputCondionalMode;
	}

	public function setLastOutputCondionalMode(bool $condionalMode){
		$this->lastOutputCondionalMode = $condionalMode;
		$this->onChanged();
	}

	public function isLastOutputRedstoneMode() : bool{
		return $this->lastOutputRedstoneMode;
	}

	public function setLastOutputRedstoneMode(bool $redstoneMode){
		$this->lastOutputRedstoneMode = $redstoneMode;
		$this->onChanged();
	}

	public function setLastOutputParams(ListTag $params){
		$this->lastOutputParams = $params;
		$this->onChanged();
	}

	/**
	 * @return CompoundTag
	 */
	public function getSpawnCompound(){
		$nbt = new CompoundTag("", [
			new StringTag("id", Tile::COMMAND_BLOCK),
			new IntTag("x", (int) $this->x),
			new IntTag("y", (int) $this->y),
			new IntTag("z", (int) $this->z),
			new ByteTag("conditionalMode", $this->conditionalMode ? 1 : 0),
			new ByteTag("auto", $this->auto ? 1 : 0),
			new ByteTag("TrackOutput", $this->trackOutput ? 1 : 0),
			new IntTag("LPCommandMode", $this->lastOutputCommandMode),
			new ByteTag("LPCondionalMode", $this->lastOutputCondionalMode ? 1 : 0),
			new ByteTag("LPRedstoneMode", $this->lastOutputRedstoneMode ? 1 : 0),
			new IntTag("SuccessCount", $this->successCount),
			new ByteTag("conditionMet", $this->conditionMet ? 1 : 0)
		]);

		if($this->command !== ""){
			$nbt->Command = new StringTag("Command", $this->command);
		}

		if($this->lastOutput !== ""){
			$nbt->LastOutput = new StringTag("LastOutput", $this->lastOutput);
		}

		if(isset($this->lastOutputParams) && $this->lastOutputParams->count() > 0){
			$nbt->LastOutputParams = $this->lastOutputParams;
		}

		if($this->hasName()){
			$nbt->CustomName = $this->namedtag->CustomName;
		}

		return $nbt;
	}
}
