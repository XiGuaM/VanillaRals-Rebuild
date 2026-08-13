<?php

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

#include <rules/DataPacket.h>

use pocketmine\command\Command;
use pocketmine\command\overload\CommandEnum;
use pocketmine\command\overload\CommandParameter;
use function json_encode;

class AvailableCommandsPacket extends DataPacket{

	const NETWORK_ID = ProtocolInfo::AVAILABLE_COMMANDS_PACKET;

	/** @var Command[] */
	public $commands = []; //JSON-encoded command data
	public $unknown;

	protected function getPreparedCommandData() : array {
		$result = [];

		foreach ($this->commands as $cmd) {
			if ($cmd instanceof Command) {
				if ($cmd->getName() == "help") continue;

				$commandData = [
					"versions" => [
						[
							"description" => $cmd->getDescription(),
							"permission" => $this->convertPermissionLevel($cmd->getPermissionLevel()),
							"overloads" => []
						]
					]
				];

				$aliases = $cmd->getAliases();
				if (!empty($aliases)) {
					$commandData["versions"][0]["aliases"] = $aliases;
				}

				$overloads = $cmd->getOverloads();
				foreach ($overloads as $overloadName => $overload) {
					$overloadData = [
						"input" => [
							"parameters" => []
						]
					];

					/** @var CommandParameter $param */
					foreach ($overload->getParameters() as $param) {
						$paramData = $this->convertParameterToArray($param);
						$overloadData["input"]["parameters"][] = $paramData;
					}

					$commandData["versions"][0]["overloads"][$overloadName] = $overloadData;
				}

				$result[$cmd->getName()] = $commandData;
			}
		}

		return $result;
	}

	protected function convertParameterToArray(CommandParameter $param) : array {
		$result = [
			"name" => $param->getName(),
			"type" => $param->getType()
		];

		if ($param->isOptional()) {
			$result["optional"] = true;
		}

		if ($param->getType() == CommandParameter::TYPE_ENUM && $param->getEnum() != null) {
			$enum = $param->getEnum();
			if ($enum->getType() == CommandEnum::TYPE_CUSTOM && !empty($enum->getValues())) {
				$result["enum_values"] = $enum->getValues();
			} else {
				$result["enum_type"] = $enum->getType();
			}
		}

		return $result;
	}

	protected function convertPermissionLevel(int $level) : string {
		return match ($level) {
			0 => "any",
			1 => "gamemasters",
			2 => "admin",
			3 => "host",
			4 => "owner",
			default => "any",
		};
	}

	public function decode(){

	}

	public function encode(){
		$this->reset();
		$this->putString(json_encode($this->getPreparedCommandData()));
		$this->putString($this->unknown);
	}

	public function getName(){
		return "AvailableCommandsPacket";
	}
}
