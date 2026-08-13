<?php

declare(strict_types=1);

namespace pocketmine\command\overload;

class CommandEnum {

	protected $type;
	protected $values = [];

	const TYPE_CUSTOM = "custom";
	const TYPE_ITEM = "itemType";
	const TYPE_BLOCK = "blockType";
	const TYPE_EFFECT = "effectType";
	const TYPE_ENTITY = "entityType";
	const TYPE_FEATURE = "featureType";
	const TYPE_GAMERULE = "gameRuleTypes";
	const TYPE_BLOCK_SLOT = "blockSlotType";
	const TYPE_ENTITY_SLOT = "entitySlotType";
	const TYPE_ENCHANTMENT = "enchantmentType";

	public function __construct(string $type = self::TYPE_CUSTOM, array $values = []) {
		$this->type = $type;
		$this->values = $values;
	}

	public function getType() : string {
		return $this->type;
	}

	public function getValues() : array {
		return $this->values;
	}
}
