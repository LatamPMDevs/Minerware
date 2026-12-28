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

use pocketmine\math\Vector3;

/**
 * A 3D region in a world, used for example as the playable area of a {@see \IvanCraft623\Ludus\arena\phase\PhasePolicy}.
 */
interface Area{

	/**
	 * Whether a continuous position (a player, a projectile or a block center) is inside this area.
	 */
	public function contains(Vector3 $position) : bool;

	/**
	 * Whether the block at this position is inside this area, checked at its center.
	 */
	public function containsBlock(Vector3 $position) : bool;
}