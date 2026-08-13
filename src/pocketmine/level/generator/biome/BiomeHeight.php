<?php

declare(strict_types=1);

namespace pocketmine\level\generator\biome;

class BiomeHeight{

	/** @var float */
	public $height;

	/** @var float */
	public $scale;

	public function __construct(float $height, float $scale){
		$this->height = $height;
		$this->scale = $scale;
	}
}
