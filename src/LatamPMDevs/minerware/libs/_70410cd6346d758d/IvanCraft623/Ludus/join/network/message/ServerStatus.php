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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join\network\message;

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join\network\ArenaStatus;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join\network\ServerAddress;

/**
 * A server says how its matches are doing. If it stops saying it, it is down.
 */
final readonly class ServerStatus implements Message{

	/**
	 * @param list<ArenaStatus> $arenas
	 */
	public function __construct(
		public string $gameId,
		public ServerAddress $server,
		public bool $canCreateArena,
		public array $arenas
	){
	}
}