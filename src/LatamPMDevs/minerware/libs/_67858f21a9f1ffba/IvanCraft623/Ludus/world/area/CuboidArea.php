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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\world\area;

use pocketmine\math\Vector3;

/**
 * An axis-aligned box, inclusive on {@see self::$min} and exclusive on {@see self::$max}.
 */
final readonly class CuboidArea implements Area{

	public Vector3 $min;

	public Vector3 $max;

	public function __construct(Vector3 $corner1, Vector3 $corner2){
		$this->min = Vector3::minComponents($corner1, $corner2);
		$this->max = Vector3::maxComponents($corner1, $corner2);
	}

	/**
	 * Returns a cuboid that covers every block from one corner to the other, inclusive.
	 */
	public static function fromBlocks(Vector3 $corner1, Vector3 $corner2) : self{
		$min = Vector3::minComponents($corner1->floor(), $corner2->floor());
		$max = Vector3::maxComponents($corner1->floor(), $corner2->floor())->add(1, 1, 1);

		return new self($min, $max);
	}

	public function contains(Vector3 $position) : bool{
		return $position->x >= $this->min->x && $position->x < $this->max->x
			&& $position->y >= $this->min->y && $position->y < $this->max->y
			&& $position->z >= $this->min->z && $position->z < $this->max->z;
	}

	public function containsBlock(Vector3 $position) : bool{
		return $this->contains(new Vector3($position->getFloorX() + 0.5, $position->getFloorY() + 0.5, $position->getFloorZ() + 0.5));
	}
}