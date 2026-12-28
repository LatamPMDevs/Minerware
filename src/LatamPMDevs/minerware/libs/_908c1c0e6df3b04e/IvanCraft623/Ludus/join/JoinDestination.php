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

use pocketmine\player\Player;

/**
 * Where a group is going to play: a match of this server, another server...
 */
interface JoinDestination{

	/**
	 * Takes a group there. Those who can't go have either not moved or already left their match: {@see JoinService::send()}
	 * takes the last ones to the lobby. If the answer is {@see JoinResult::TRANSFERRED}, it also takes out of their match
	 * whoever is still in it.
	 *
	 * @param non-empty-list<Player> $players
	 */
	public function send(array $players) : JoinResult|JoinRefusal;
}