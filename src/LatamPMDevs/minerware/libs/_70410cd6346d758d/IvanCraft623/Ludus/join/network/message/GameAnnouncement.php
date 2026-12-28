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

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join\network\ServerAddress;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\option\JoinOption;

/**
 * A server says which game it has and what players can ask of it. The service passes it on to the lobbies.
 */
final readonly class GameAnnouncement implements Message{

	/** A number that every language can read. */
	public const NO_LIMIT = 0x7fffffff;

	/**
	 * @param list<JoinOption> $options
	 * @param int              $maxGroupSize how many can enter a new match together
	 */
	public function __construct(
		public string $gameId,
		public ServerAddress $server,
		public array $options,
		public int $maxGroupSize = self::NO_LIMIT
	){
	}
}