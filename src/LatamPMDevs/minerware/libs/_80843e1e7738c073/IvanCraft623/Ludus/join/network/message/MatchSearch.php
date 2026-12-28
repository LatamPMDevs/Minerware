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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\network\message;

use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\option\JoinPreferences;
use Ramsey\Uuid\UuidInterface;

/**
 * A server asks the service for a match for a group. {@see SearchResult} is the answer.
 */
final readonly class MatchSearch implements Message{

	/**
	 * @param non-empty-list<UuidInterface> $playerIds
	 * @param ?string                       $code      of the private match they want to enter, in capitals
	 * @param bool                          $private   whether they want a new private match
	 */
	public function __construct(
		public UuidInterface $searchId,
		public string $gameId,
		public array $playerIds,
		public JoinPreferences $preferences = new JoinPreferences(),
		public ?string $code = null,
		public bool $private = false
	){
	}
}