<?php

declare(strict_types=1);

namespace pocketmine\level\generator\biome;

class BiomeClimate{

	/** @var float */
	public $temperature;

	/** @var float */
	public $humidity;

	/** @var bool */
	public $rainy;

	public function __construct(float $temperature, float $humidity, bool $rainy){
		$this->temperature = $temperature;
		$this->humidity = $humidity;
		$this->rainy = $rainy;
	}
}
