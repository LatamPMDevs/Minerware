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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\gameplay\spawn;

use Closure;
use pocketmine\entity\Location;
use pocketmine\player\Player;

/**
 * Uses another selector for each group of players, such as each team or each role.
 */
final class GroupSpawnSelector implements SpawnSelector{

	/**
	 * @param Closure(Player) : SpawnSelector $getSelector returns the selector of the group a player is in. Always return
	 *                                                     the same one for a group, because it remembers what it chose
	 */
	public function __construct(private readonly Closure $getSelector){
	}

	public function selectSpawn(Player $player) : Location{
		return ($this->getSelector)($player)->selectSpawn($player);
	}
}