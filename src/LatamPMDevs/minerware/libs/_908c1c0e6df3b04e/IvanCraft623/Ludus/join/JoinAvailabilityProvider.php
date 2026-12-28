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

use Closure;
use pocketmine\utils\ObjectSet;

/**
 * Where signs and NPCs get their numbers. {@see LocalAvailabilityProvider} counts the matches of this server; write your own
 * if they are on others.
 */
interface JoinAvailabilityProvider{

	/**
	 * @param ?string $filter what the sign or NPC asks for, such as the name of a map, or null for any match
	 */
	public function getAvailability(?string $filter) : JoinAvailability;

	/**
	 * Call these whenever the numbers change.
	 *
	 * @return ObjectSet<Closure() : void>
	 */
	public function getChangeHooks() : ObjectSet;
}