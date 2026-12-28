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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join;

use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\arena\Arena;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\arena\ArenaManager;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\lobby\WaitingLobbyNotFoundException;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\world\template\WorldTemplateException;
use pocketmine\world\WorldException;

/**
 * How a game opens its matches. {@see LocalMatchmaker} uses it when no open match will do.
 *
 * @template-covariant TArena of Arena = Arena
 */
interface ArenaFactory{

	/**
	 * Whether a match can be created now. Return false if something is missing, for example because there are no maps:
	 * players are told {@see StandardRefusal::NO_ARENA_AVAILABLE}, and other servers don't send anyone here for a new one.
	 */
	public function canCreateArena() : bool;

	/**
	 * How many can enter a new match together. Bigger groups are told {@see StandardRefusal::PARTY_TOO_LARGE} without
	 * loading a world. `PHP_INT_MAX` means there is no limit.
	 */
	public function getMaxGroupSize() : int;

	/**
	 * Creates an arena. {@see LocalMatchmaker} registers it in the {@see ArenaManager}.
	 *
	 * @return TArena|JoinRefusal the arena, or why it can't be created
	 *
	 * @throws WaitingLobbyNotFoundException
	 * @throws WorldTemplateException
	 * @throws WorldException
	 */
	public function createArena(ArenaRequest $request) : Arena|JoinRefusal;
}