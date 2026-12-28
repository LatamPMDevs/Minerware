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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network;

use InvalidArgumentException;

/**
 * Where players connect to enter a server.
 */
final readonly class ServerAddress{

	private const MAX_PORT = 65535;

	public function __construct(
		public string $address,
		public int $port
	){
		if($port < 1 || $port > self::MAX_PORT){
			throw new InvalidArgumentException("The port must be between 1 and " . self::MAX_PORT . ", got $port");
		}
	}

	public function __toString() : string{
		return $this->address . ":" . $this->port;
	}
}