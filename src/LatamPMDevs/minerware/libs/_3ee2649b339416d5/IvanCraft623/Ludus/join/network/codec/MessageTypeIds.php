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
 * Tells each type of message from the others. Yours need another one: see {@see MessageSerializer::getTypeId()}.
 */
final class MessageTypeIds{

	private function __construct(){
	}

	public const GAME_ANNOUNCEMENT = "game_announcement";
	public const SERVER_STATUS = "server_status";
	public const MATCH_SEARCH = "match_search";
	public const SEARCH_CANCELLATION = "search_cancellation";
	public const SEARCH_RESULT = "search_result";
	public const PLACE_REQUEST = "place_request";
	public const PLACE_RESPONSE = "place_response";
	public const PLACE_RELEASE = "place_release";
}