<?php

declare(strict_types=1);

namespace pocketmine\command\overload;

class CommandParameter {

	const TYPE_INT = "int";
	const TYPE_BOOL = "bool";
	const TYPE_ENUM = "stringenum";
	const TYPE_FLOAT = "float";
	const TYPE_TARGET = "target";
	const TYPE_STRING = "string";
	const TYPE_RAWTEXT = "rawtext";
	const TYPE_POSITION = "blockpos";
	const TYPE_ROTATION = "rotation";
	const TYPE_COMPONENTS = "components";

	protected $name;
	protected $type;
	protected $optional;
	protected $enum;

	public function __construct(string $name, string $type = self::TYPE_RAWTEXT, bool $optional = true, CommandEnum $enum = null) {
		$this->name = $name;
		$this->type = $type;
		$this->enum = $enum;
		$this->optional = $optional;
	}

	public function getName() : string {
		return $this->name;
	}

	public function getType() : string {
		return $this->type;
	}

	public function getEnum() {
		return $this->enum;
	}

	public function isOptional() : bool {
		return $this->optional;
	}
}
