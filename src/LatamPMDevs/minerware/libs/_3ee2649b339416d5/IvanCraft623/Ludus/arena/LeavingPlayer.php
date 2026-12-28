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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\arena;

use Closure;
use pocketmine\player\Player;

/**
 * Someone who is out of an arena, but not reset yet.
 *
 * @internal used by {@see ArenaPlayers}
 */
final readonly class LeavingPlayer{

	/**
	 * @param Closure(Player, bool) : void $onDetach
	 */
	public function __construct(
		public Player $player,
		public bool $wasSpectator,
		public Closure $onDetach
	){
	}
}