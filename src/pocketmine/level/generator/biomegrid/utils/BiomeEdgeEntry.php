<?php

declare(strict_types=1);

namespace pocketmine\level\generator\biomegrid\utils;

final class BiomeEdgeEntry{

	/** @var int[]|null */
	public $value = null;

	/**
	 * @param array<int, int> $key
	 * @param int[]           $value
	 */
	public function __construct(public array $key, array $value = null){
		if($value !== null){
			$this->value = [];
			foreach($value as $v){
				$this->value[$v] = $v;
			}
		}
	}
}
