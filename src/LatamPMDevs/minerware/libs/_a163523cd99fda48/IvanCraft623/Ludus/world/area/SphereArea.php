<?php

/*
 *  _               _
 * | |             | |
 * | |    _   _  __| |_   _ ___
 * | |   | | | |/ _` | | | / __|
 * | |___| |_| | (_| | |_| \__ \
 * |______\__,_|\__,_|\__,_|___/
 *
 * A composable PocketMine-MP virion for building minigames.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author IvanCraft623
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\world\area;

use InvalidArgumentException;
use pocketmine\math\Vector3;

/**
 * A 3D sphere centered at {@see self::$center}.
 */
final readonly class SphereArea implements Area{

	/**
	 * @param float $radius in blocks, must be greater than 0
	 */
	public function __construct(
		public Vector3 $center,
		public float $radius
	){
		if($radius <= 0){
			throw new InvalidArgumentException("Radius must be greater than 0, got $radius");
		}
	}

	public function contains(Vector3 $position) : bool{
		return $position->distanceSquared($this->center) <= $this->radius * $this->radius;
	}

	public function containsBlock(Vector3 $position) : bool{
		return $this->contains(new Vector3($position->getFloorX() + 0.5, $position->getFloorY() + 0.5, $position->getFloorZ() + 0.5));
	}
}