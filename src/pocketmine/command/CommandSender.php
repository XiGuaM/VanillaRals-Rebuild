<?php

declare(strict_types=1);

namespace pocketmine\command;

use pocketmine\permission\Permissible;

interface CommandSender extends Permissible {

	/**
	 * @param string $message
	 */
	public function sendMessage($message);

	/**
	 * @return \pocketmine\Server
	 */
	public function getServer();

	/**
	 * @return string
	 */
	public function getName();

	/**
	 * Returns the line height of the command-sender's screen. Used for determining sizes for command output pagination
	 * such as in the /help command.
	 */
	public function getScreenLineHeight() : int;

	/**
	 * Sets the line height used for command output pagination for this command sender. `null` will reset it to default.
	 */
	public function setScreenLineHeight(int $height = null);

}
