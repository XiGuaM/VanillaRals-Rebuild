<?php

declare(strict_types=1);

namespace pocketmine\command;

interface CommandMap {

	/**
	 * @param string    $fallbackPrefix
	 * @param Command[] $commands
	 */
	public function registerAll($fallbackPrefix, array $commands);

	/**
	 * @param string $fallbackPrefix
	 * @param string $label
	 */
	public function register($fallbackPrefix, Command $command, $label = null);

	/**
	 * @return bool
	 */
	public function dispatch(CommandSender $sender, string $cmdLine);

	/**
	 * @return void
	 */
	public function clearCommands();

	/**
	 * @param string $name
	 *
	 * @return Command
	 */
	public function getCommand($name);

}
