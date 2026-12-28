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

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\option\JoinPreferences;
use pocketmine\player\Player;

/**
 * What a new match is for: see {@see ArenaFactory}.
 */
final readonly class ArenaRequest{

	/**
	 * @param JoinPreferences $preferences the arena must have the required options
	 * @param int             $groupSize   how many will enter together
	 * @param bool            $private     whether the arena must be private, with a code. Only asked for with {@see JoinService::joinNewPrivateArena()} or by another server
	 * @param ?Player         $initiator   who asked for it, or null if they are on another server
	 * @param array<string>   $data        what the matchmaking service says about the group: see {@see HoldRequest}
	 */
	public function __construct(
		public JoinPreferences $preferences,
		public int $groupSize,
		public bool $private = false,
		public ?Player $initiator = null,
		public array $data = []
	){
	}
}