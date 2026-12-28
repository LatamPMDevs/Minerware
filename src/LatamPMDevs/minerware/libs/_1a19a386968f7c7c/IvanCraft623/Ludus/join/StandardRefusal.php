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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\join;

/**
 * The reasons that Ludus knows. There can be more in the future, so always write a `default` in a `match`.
 */
enum StandardRefusal implements JoinRefusal{

	case SEARCH_CANCELLED;
	/**
	 * No match was found for them in time.
	 */
	case SEARCH_TIMED_OUT;
	case NO_WAITING_LOBBY;
	/**
	 * The game can't create a match, for example because it has no maps.
	 */
	case NO_ARENA_AVAILABLE;
	/**
	 * What they wrote is not something they can ask for, such as a map that does not exist.
	 */
	case UNKNOWN_OPTION;
	case CODE_NOT_FOUND;
	/**
	 * Every match they could enter has no place for them.
	 */
	case ARENA_FULL;
	/**
	 * The match they want to enter has already started, or is over.
	 */
	case ARENA_NOT_JOINABLE;
	/**
	 * Nobody can watch that match, or not at this moment.
	 */
	case NOT_SPECTATABLE;
	case NO_PERMISSION;
	case COOLDOWN;
	case NOT_PARTY_LEADER;
	case PARTY_TOO_LARGE;
	case PARTY_MEMBER_NO_PERMISSION;
	/**
	 * The server lets nobody else in, for example because it is about to stop.
	 */
	case NOT_ACCEPTING_JOINS;
	case ERROR;

	public function getId() : string{
		return $this->name;
	}
}