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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join;

use pocketmine\promise\Promise;

/**
 * Decides where each group plays. {@see LocalMatchmaker} chooses among the matches of this server; write your own to ask a
 * service that knows all of your servers.
 */
interface Matchmaker{

	/**
	 * Looks for a place for a group. The answer can be immediate or take a while, for example in a queue: {@see JoinService}
	 * cancels the search when its time is over.
	 *
	 * @return Promise<JoinDestination|JoinRefusal> where they go, or why they can't
	 */
	public function findDestination(JoinRequest $request) : Promise;

	/**
	 * Called when a group stops waiting for the answer to a request, which is ignored if it comes anyway, or when it came and
	 * they couldn't go there.
	 */
	public function cancelSearch(JoinRequest $request) : void;
}