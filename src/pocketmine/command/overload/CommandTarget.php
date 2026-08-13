<?php

declare(strict_types=1);

namespace pocketmine\command\overload;

use function in_array;

class CommandTarget{

	protected $mainTarget = false;
	protected $playersOnly = false;
	protected $allowDeadPlayers = false;

	const FLAG_MAIN_TARGET = "main_target";
	const FLAG_PLAYERS_ONLY = "players_only";
	const FLAG_ALLOW_DEAD_PLAYERS = "allow_dead_players";

	const SELECTOR_ALL = "allPlayers";
	const SELECTOR_NEAR = "nearestPlayer";
	const SELECTOR_RAND = "randomPlayer";
	const SELECTOR_ENTITY = "allEntities";

	public function __construct(array $flags = []) {
		if (in_array(self::FLAG_MAIN_TARGET, $flags, true)) $mainTarget = true;
		if (in_array(self::FLAG_PLAYERS_ONLY, $flags, true)) $playersOnly = true;
		if (in_array(self::FLAG_ALLOW_DEAD_PLAYERS, $flags, true)) $allowDeadPlayers = true;
	}

	public function isMainTarget() : bool {
		return $this->mainTarget;
	}

	public function isPlayersOnly() : bool {
		return $this->playersOnly;
	}

	public function isAllowDeadPlayers() : bool {
		return $this->allowDeadPlayers;
	}
}
