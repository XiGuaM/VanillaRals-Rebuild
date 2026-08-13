<?php

declare(strict_types=1);

namespace pocketmine\level\generator\noise\octaves;

use pocketmine\level\generator\noise\glowstone\PerlinOctaveGenerator;
use pocketmine\level\generator\noise\glowstone\SimplexNoise;

/**
 * @template H of PerlinOctaveGenerator
 * @template R1 of PerlinOctaveGenerator
 * @template R2 of PerlinOctaveGenerator
 * @template D of PerlinOctaveGenerator
 */
class TheEndWorldOctaves{

	/** @var PerlinOctaveGenerator */
	public $roughness;
	/** @var PerlinOctaveGenerator */
	public $roughness_2;
	/** @var PerlinOctaveGenerator */
	public $detail;
	/** @var SimplexNoise */
	public $island;

	public function __construct(PerlinOctaveGenerator $roughness, PerlinOctaveGenerator $roughness_2, PerlinOctaveGenerator $detail, SimplexNoise $island){
		$this->roughness = $roughness;
		$this->roughness_2 = $roughness_2;
		$this->detail = $detail;
		$this->island = $island;
	}
}
