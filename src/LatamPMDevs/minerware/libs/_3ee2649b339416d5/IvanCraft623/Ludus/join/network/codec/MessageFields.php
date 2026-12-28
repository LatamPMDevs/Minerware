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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\codec;

/**
 * Names of the fields of the messages, which the other side has to know.
 */
final class MessageFields{

	private function __construct(){
	}

	// What every message has
	public const VERSION = "version";
	public const MESSAGE = "message";

	// Who and what for
	public const GAME_ID = "gameId";
	public const PLAYER_IDS = "playerIds";
	public const SEARCH_ID = "searchId";
	public const REQUEST_ID = "requestId";
	public const ARENA_ID = "arenaId";

	// Servers
	public const ADDRESS = "address";
	public const PORT = "port";
	public const MAX_GROUP_SIZE = "maxGroupSize";
	public const CAN_CREATE_ARENA = "canCreateArena";
	public const ARENAS = "arenas";

	// Matches
	public const PLAYERS = "players";
	public const REMAINING_SLOTS = "remainingSlots";
	public const JOINABLE = "joinable";
	public const CODE = "code";
	public const PRIVATE = "private";
	public const RETURNING_PLAYER_IDS = "returningPlayerIds";
	public const DATA = "data";

	// Options
	public const OPTIONS = "options";
	public const REQUIRED = "required";
	public const PREFERRED = "preferred";
	public const TYPE = "type";
	public const NAME = "name";
	public const NAMES = "names";

	// Answers
	public const REFUSAL = "refusal";
}