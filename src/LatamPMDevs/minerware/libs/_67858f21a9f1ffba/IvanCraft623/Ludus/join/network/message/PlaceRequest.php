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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\network\message;

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena\HeldPlaces;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\option\JoinPreferences;
use Ramsey\Uuid\UuidInterface;

/**
 * The service asks a server to hold places for a group. {@see PlaceResponse} is the answer, and
 * {@see PlaceRelease} frees them if the group is no longer coming.
 */
final readonly class PlaceRequest implements Message{

	/**
	 * @param non-empty-list<UuidInterface> $playerIds
	 * @param ?UuidInterface                $arenaId   null to choose or create one there
	 * @param bool                          $private   whether to create a private match
	 * @param array<string>                 $data      whatever the game has to know about the group, such as their level: see {@see HeldPlaces::getPlace()}
	 */
	public function __construct(
		public UuidInterface $requestId,
		public string $gameId,
		public array $playerIds,
		public JoinPreferences $preferences = new JoinPreferences(),
		public ?UuidInterface $arenaId = null,
		public bool $private = false,
		public array $data = []
	){
	}
}