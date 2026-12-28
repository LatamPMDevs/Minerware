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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\gameplay\spawn;

use pocketmine\entity\Location;
use pocketmine\player\Player;

/**
 * Chooses where each player appears in a match. Implement it to choose in your own way.
 */
interface SpawnSelector{

	/**
	 * Chooses a spawn for a player. It does not teleport them.
	 */
	public function selectSpawn(Player $player) : Location;
}