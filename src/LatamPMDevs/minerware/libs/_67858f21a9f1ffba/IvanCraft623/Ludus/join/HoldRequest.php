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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join;

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena\HeldPlaces;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\option\JoinPreferences;
use Ramsey\Uuid\UuidInterface;

/**
 * A group on their way from another server, who need places: see {@see LocalMatchmaker::holdPlaces()}.
 */
final readonly class HoldRequest{

	/**
	 * @param non-empty-list<UuidInterface> $playerIds a group, which stays together
	 * @param ?UuidInterface                $arenaId   the match they go to, or null to choose one, or create it
	 * @param bool                          $private   whether to create a private match
	 * @param int                           $seconds   how long they have to arrive
	 * @param ?UuidInterface                $requestId to free the places later with {@see LocalMatchmaker::releasePlaces()}, and to ask again without holding others
	 * @param array<string>                 $data      whatever the game has to know about the group: see {@see HeldPlaces::getPlace()}
	 */
	public function __construct(
		public array $playerIds,
		public JoinPreferences $preferences = new JoinPreferences(),
		public ?UuidInterface $arenaId = null,
		public bool $private = false,
		public int $seconds = LocalMatchmaker::DEFAULT_HOLD_SECONDS,
		public ?UuidInterface $requestId = null,
		public array $data = []
	){
	}
}