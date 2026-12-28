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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\join;

/**
 * Why someone can't play. {@see StandardRefusal} has the usual reasons. For your own, write another enum that implements this.
 */
interface JoinRefusal{

	/**
	 * The same on every server. It must not be the one of a {@see StandardRefusal}. Compare it if you have several servers:
	 * your refusals arrive from the others as an {@see network\UnknownRefusal}.
	 */
	public function getId() : string;
}