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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\map;

use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\option\JoinOption;

/**
 * The details of a map: its spawns and whatever else your game needs. See {@see MapManager}. Players can ask for a match on
 * it, as with any other {@see JoinOption}.
 */
interface Map extends JoinOption{

	/** What {@see JoinOption::getTypeId()} returns in every map, so a lobby can tell them from other options. */
	public const TYPE_ID = "map";

	/**
	 * What {@see MapManager} writes to the file of the map, and later reads again.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray() : array;
}