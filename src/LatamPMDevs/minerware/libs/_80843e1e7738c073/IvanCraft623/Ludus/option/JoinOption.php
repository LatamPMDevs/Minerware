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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\option;

/**
 * Something players can ask of a match: its mode, its map, a kit... Use an enum for fixed choices, or the object
 * your game already has for those read from a file.
 */
interface JoinOption{

	/**
	 * Tells what is chosen, such as "mode" or "map". All the choices of the same thing return the same.
	 */
	public function getTypeId() : string;

	/**
	 * Tells this choice from the others of its type. Capitals don't matter.
	 */
	public function getName() : string;
}