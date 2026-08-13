<?php

declare(strict_types=1);

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
*/

namespace pocketmine\utils;

use function defined;
use function function_exists;
use function getenv;
use function getopt;
use function posix_ttyname;
use const STDOUT;

abstract class Terminal {
	public static $FORMAT_BOLD = "";
	public static $FORMAT_OBFUSCATED = "";
	public static $FORMAT_ITALIC = "";
	public static $FORMAT_UNDERLINE = "";
	public static $FORMAT_STRIKETHROUGH = "";

	public static $FORMAT_RESET = "";

	public static $COLOR_BLACK = "";
	public static $COLOR_DARK_BLUE = "";
	public static $COLOR_DARK_GREEN = "";
	public static $COLOR_DARK_AQUA = "";
	public static $COLOR_DARK_RED = "";
	public static $COLOR_PURPLE = "";
	public static $COLOR_GOLD = "";
	public static $COLOR_GRAY = "";
	public static $COLOR_DARK_GRAY = "";
	public static $COLOR_BLUE = "";
	public static $COLOR_GREEN = "";
	public static $COLOR_AQUA = "";
	public static $COLOR_RED = "";
	public static $COLOR_LIGHT_PURPLE = "";
	public static $COLOR_YELLOW = "";
	public static $COLOR_WHITE = "";

	public static $BG_COLOR_BLACK = "";
	public static $BG_COLOR_DARK_BLUE = "";
	public static $BG_COLOR_DARK_GREEN = "";
	public static $BG_COLOR_DARK_AQUA = "";
	public static $BG_COLOR_DARK_RED = "";
	public static $BG_COLOR_PURPLE = "";
	public static $BG_COLOR_GOLD = "";
	public static $BG_COLOR_GRAY = "";
	public static $BG_COLOR_DARK_GRAY = "";
	public static $BG_COLOR_BLUE = "";
	public static $BG_COLOR_GREEN = "";
	public static $BG_COLOR_AQUA = "";
	public static $BG_COLOR_RED = "";
	public static $BG_COLOR_LIGHT_PURPLE = "";
	public static $BG_COLOR_YELLOW = "";
	public static $BG_COLOR_WHITE = "";

	private static $formattingCodes = null;

	/**
	 * @return bool|null
	 */
	public static function hasFormattingCodes(){
		if(self::$formattingCodes === null){
			$opts = getopt("", ["enable-ansi", "disable-ansi"]);
			if(isset($opts["disable-ansi"])){
				self::$formattingCodes = false;
			}else{
				self::$formattingCodes = ((Utils::getOS() !== "win" && getenv("TERM") != "" && (!function_exists("posix_ttyname") || !defined("STDOUT") || posix_ttyname(STDOUT) !== false)) || isset($opts["enable-ansi"]));
			}
		}

		return self::$formattingCodes;
	}

	protected static function getFallbackEscapeCodes(){
		self::$FORMAT_BOLD = "\x1b[1m";
		self::$FORMAT_OBFUSCATED = "";
		self::$FORMAT_ITALIC = "\x1b[3m";
		self::$FORMAT_UNDERLINE = "\x1b[4m";
		self::$FORMAT_STRIKETHROUGH = "\x1b[9m";
		self::$FORMAT_RESET = "\x1b[m";

		self::$COLOR_BLACK = "\x1b[38;5;16m";
		self::$COLOR_DARK_BLUE = "\x1b[38;5;19m";
		self::$COLOR_DARK_GREEN = "\x1b[38;5;34m";
		self::$COLOR_DARK_AQUA = "\x1b[38;5;37m";
		self::$COLOR_DARK_RED = "\x1b[38;5;124m";
		self::$COLOR_PURPLE = "\x1b[38;5;127m";
		self::$COLOR_GOLD = "\x1b[38;5;214m";
		self::$COLOR_GRAY = "\x1b[38;5;145m";
		self::$COLOR_DARK_GRAY = "\x1b[38;5;59m";
		self::$COLOR_BLUE = "\x1b[38;5;63m";
		self::$COLOR_GREEN = "\x1b[38;5;83m";
		self::$COLOR_AQUA = "\x1b[38;5;87m";
		self::$COLOR_RED = "\x1b[38;5;203m";
		self::$COLOR_LIGHT_PURPLE = "\x1b[38;5;207m";
		self::$COLOR_YELLOW = "\x1b[38;5;227m";
		self::$COLOR_WHITE = "\x1b[38;5;231m";

		self::$BG_COLOR_BLACK = "\x1b[48;5;16m";
		self::$BG_COLOR_DARK_BLUE = "\x1b[48;5;19m";
		self::$BG_COLOR_DARK_GREEN = "\x1b[48;5;34m";
		self::$BG_COLOR_DARK_AQUA = "\x1b[48;5;37m";
		self::$BG_COLOR_DARK_RED = "\x1b[48;5;124m";
		self::$BG_COLOR_PURPLE = "\x1b[48;5;127m";
		self::$BG_COLOR_GOLD = "\x1b[48;5;214m";
		self::$BG_COLOR_GRAY = "\x1b[48;5;145m";
		self::$BG_COLOR_DARK_GRAY = "\x1b[48;5;59m";
		self::$BG_COLOR_BLUE = "\x1b[48;5;63m";
		self::$BG_COLOR_GREEN = "\x1b[48;5;83m";
		self::$BG_COLOR_AQUA = "\x1b[48;5;87m";
		self::$BG_COLOR_RED = "\x1b[48;5;203m";
		self::$BG_COLOR_LIGHT_PURPLE = "\x1b[48;5;207m";
		self::$BG_COLOR_YELLOW = "\x1b[48;5;227m";
		self::$BG_COLOR_WHITE = "\x1b[48;5;231m";
	}

	protected static function getEscapeCodes(){
		self::$FORMAT_BOLD = `tput bold`;
		self::$FORMAT_OBFUSCATED = `tput smacs`;
		self::$FORMAT_ITALIC = `tput sitm`;
		self::$FORMAT_UNDERLINE = `tput smul`;
		self::$FORMAT_STRIKETHROUGH = "\x1b[9m";
		self::$FORMAT_RESET = `tput sgr0`;

		$colors = (int) `tput colors`;

		if($colors > 8){
			self::$COLOR_BLACK = $colors >= 256 ? `tput setaf 16` : `tput setaf 0`;
			self::$COLOR_DARK_BLUE = $colors >= 256 ? `tput setaf 19` : `tput setaf 4`;
			self::$COLOR_DARK_GREEN = $colors >= 256 ? `tput setaf 34` : `tput setaf 2`;
			self::$COLOR_DARK_AQUA = $colors >= 256 ? `tput setaf 37` : `tput setaf 6`;
			self::$COLOR_DARK_RED = $colors >= 256 ? `tput setaf 124` : `tput setaf 1`;
			self::$COLOR_PURPLE = $colors >= 256 ? `tput setaf 127` : `tput setaf 5`;
			self::$COLOR_GOLD = $colors >= 256 ? `tput setaf 214` : `tput setaf 3`;
			self::$COLOR_GRAY = $colors >= 256 ? `tput setaf 145` : `tput setaf 7`;
			self::$COLOR_DARK_GRAY = $colors >= 256 ? `tput setaf 59` : `tput setaf 8`;
			self::$COLOR_BLUE = $colors >= 256 ? `tput setaf 63` : `tput setaf 12`;
			self::$COLOR_GREEN = $colors >= 256 ? `tput setaf 83` : `tput setaf 10`;
			self::$COLOR_AQUA = $colors >= 256 ? `tput setaf 87` : `tput setaf 14`;
			self::$COLOR_RED = $colors >= 256 ? `tput setaf 203` : `tput setaf 9`;
			self::$COLOR_LIGHT_PURPLE = $colors >= 256 ? `tput setaf 207` : `tput setaf 13`;
			self::$COLOR_YELLOW = $colors >= 256 ? `tput setaf 227` : `tput setaf 11`;
			self::$COLOR_WHITE = $colors >= 256 ? `tput setaf 231` : `tput setaf 15`;

			self::$BG_COLOR_BLACK = $colors >= 256 ? `tput setab 16` : `tput setab 0`;
			self::$BG_COLOR_DARK_BLUE = $colors >= 256 ? `tput setab 19` : `tput setab 4`;
			self::$BG_COLOR_DARK_GREEN = $colors >= 256 ? `tput setab 34` : `tput setab 2`;
			self::$BG_COLOR_DARK_AQUA = $colors >= 256 ? `tput setab 37` : `tput setab 6`;
			self::$BG_COLOR_DARK_RED = $colors >= 256 ? `tput setab 124` : `tput setab 1`;
			self::$BG_COLOR_PURPLE = $colors >= 256 ? `tput setab 127` : `tput setab 5`;
			self::$BG_COLOR_GOLD = $colors >= 256 ? `tput setab 214` : `tput setab 3`;
			self::$BG_COLOR_GRAY = $colors >= 256 ? `tput setab 145` : `tput setab 7`;
			self::$BG_COLOR_DARK_GRAY = $colors >= 256 ? `tput setab 59` : `tput setab 8`;
			self::$BG_COLOR_BLUE = $colors >= 256 ? `tput setab 63` : `tput setab 12`;
			self::$BG_COLOR_GREEN = $colors >= 256 ? `tput setab 83` : `tput setab 10`;
			self::$BG_COLOR_AQUA = $colors >= 256 ? `tput setab 87` : `tput setab 14`;
			self::$BG_COLOR_RED = $colors >= 256 ? `tput setab 203` : `tput setab 9`;
			self::$BG_COLOR_LIGHT_PURPLE = $colors >= 256 ? `tput setab 207` : `tput setab 13`;
			self::$BG_COLOR_YELLOW = $colors >= 256 ? `tput setab 227` : `tput setab 11`;
			self::$BG_COLOR_WHITE = $colors >= 256 ? `tput setab 231` : `tput setab 15`;
		}else{
			self::$COLOR_BLACK = self::$COLOR_DARK_GRAY = `tput setaf 0`;
			self::$COLOR_RED = self::$COLOR_DARK_RED = `tput setaf 1`;
			self::$COLOR_GREEN = self::$COLOR_DARK_GREEN = `tput setaf 2`;
			self::$COLOR_YELLOW = self::$COLOR_GOLD = `tput setaf 3`;
			self::$COLOR_BLUE = self::$COLOR_DARK_BLUE = `tput setaf 4`;
			self::$COLOR_LIGHT_PURPLE = self::$COLOR_PURPLE = `tput setaf 5`;
			self::$COLOR_AQUA = self::$COLOR_DARK_AQUA = `tput setaf 6`;
			self::$COLOR_GRAY = self::$COLOR_WHITE = `tput setaf 7`;

			self::$BG_COLOR_BLACK = self::$BG_COLOR_DARK_GRAY = `tput setab 0`;
			self::$BG_COLOR_RED = self::$BG_COLOR_DARK_RED = `tput setab 1`;
			self::$BG_COLOR_GREEN = self::$BG_COLOR_DARK_GREEN = `tput setab 2`;
			self::$BG_COLOR_YELLOW = self::$BG_COLOR_GOLD = `tput setab 3`;
			self::$BG_COLOR_BLUE = self::$BG_COLOR_DARK_BLUE = `tput setab 4`;
			self::$BG_COLOR_LIGHT_PURPLE = self::$BG_COLOR_PURPLE = `tput setab 5`;
			self::$BG_COLOR_AQUA = self::$BG_COLOR_DARK_AQUA = `tput setab 6`;
			self::$BG_COLOR_GRAY = self::$BG_COLOR_WHITE = `tput setab 7`;
		}
	}

	public static function init(){
		if(!self::hasFormattingCodes()){
			return;
		}

		switch(Utils::getOS()){
			case "linux":
			case "mac":
			case "bsd":
				self::getEscapeCodes();
				return;

			case "win":
			case "android":
				self::getFallbackEscapeCodes();
				return;
		}

		//TODO: iOS
	}

}
