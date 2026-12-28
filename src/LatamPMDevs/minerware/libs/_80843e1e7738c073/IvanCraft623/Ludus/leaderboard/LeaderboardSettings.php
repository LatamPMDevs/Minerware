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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\leaderboard;

use Closure;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\leaderboard\entity\LeaderboardEntity;
use pocketmine\player\Player;

/**
 * What one of the leaderboards of a {@see LeaderboardManager} shows and does.
 */
final readonly class LeaderboardSettings{

	/**
	 * @param Closure(Closure(list<LeaderboardEntry>) : void, Closure() : void) : void $fetchEntries       asks for the top scores
	 * @param Closure(?Player, list<LeaderboardEntry>) : string                        $formatText         floating text for an optional viewer
	 * @param Closure(?Player, int, ?LeaderboardEntry) : string                        $formatTopPlayerTag nametag of the podium NPCs for an optional viewer
	 * @param ?Closure(Player, LeaderboardEntity) : void                               $onUse              called when a player taps the text or an NPC
	 */
	public function __construct(
		public Closure $fetchEntries,
		public Closure $formatText,
		public Closure $formatTopPlayerTag,
		public ?Closure $onUse = null
	){
	}
}