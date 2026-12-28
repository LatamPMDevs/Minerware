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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join\network;

/**
 * How messages go from this server to the service, and only to it: a socket, Redis, your proxy... What arrives goes to {@see NetworkConnection::receive()}.
 */
interface MessageChannel{

	/**
	 * Sends a message without waiting. If the other side can't be reached, forget it: whoever needs an answer stops
	 * waiting on their own.
	 */
	public function send(string $message) : void;
}