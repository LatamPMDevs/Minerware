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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\arena;

use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\option\JoinPreferences;
use Ramsey\Uuid\UuidInterface;

/**
 * A place kept for one player: see {@see HeldPlaces}.
 */
final class HeldPlace{

	/**
	 * @param non-empty-list<UuidInterface> $group       everyone who comes with the player, them included
	 * @param JoinPreferences               $preferences what they asked for, to play again
	 * @param ?UuidInterface                $requestId   of whoever asked for it, to free it later
	 * @param array<string>                 $data        what the matchmaking service says about the group
	 * @param bool                          $isReturn    whether they were already playing: see {@see HeldPlaces::holdForReturn()}
	 */
	public function __construct(
		public readonly array $group,
		public readonly JoinPreferences $preferences,
		/** @internal used by {@see HeldPlaces} */
		public int $remainingTicks,
		public readonly ?UuidInterface $requestId = null,
		public readonly array $data = [],
		public readonly bool $isReturn = false
	){
	}
}