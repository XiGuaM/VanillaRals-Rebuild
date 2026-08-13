<?php

declare(strict_types=1);

namespace pocketmine\level\generator\noise\octaves;

use pocketmine\level\generator\noise\bukkit\OctaveGenerator;

/**
 * @template T of OctaveGenerator
 * @template U of OctaveGenerator
 * @template V of OctaveGenerator
 * @template W of OctaveGenerator
 * @template X of OctaveGenerator
 * @template Y of OctaveGenerator
 *
 * @extends WorldOctaves<T, U, V, W>
 */
class NetherWorldOctaves extends WorldOctaves{

	public $soul_sand;
	public $gravel;

	/**
	 * @param T $height
	 * @param U $roughness
	 * @param U $roughness_2
	 * @param V $detail
	 * @param W $surface
	 * @param X $soul_sand
	 * @param Y $gravel
	 */
	public function __construct(
		OctaveGenerator $height,
		OctaveGenerator $roughness,
		OctaveGenerator $roughness_2,
		OctaveGenerator $detail,
		OctaveGenerator $surface,
		OctaveGenerator $soul_sand,
		OctaveGenerator $gravel
	){
		$this->soul_sand = $soul_sand;
		$this->gravel = $gravel;
		parent::__construct($height, $roughness, $roughness_2, $detail, $surface);
	}
}
