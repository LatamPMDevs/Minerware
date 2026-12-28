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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\network;

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\JoinDestination;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\JoinRefusal;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\network\message\MatchSearch;
use pocketmine\promise\PromiseResolver;

/**
 * A search that the service has not answered yet.
 *
 * @internal used by {@see NetworkMatchmaker}
 */
final class PendingSearch{

	/**
	 * @param PromiseResolver<JoinDestination|JoinRefusal> $resolver
	 * @param float                                        $nextSendAt when to ask again, in seconds of the clock of the matchmaker
	 */
	public function __construct(
		public readonly MatchSearch $message,
		public readonly PromiseResolver $resolver,
		public float $nextSendAt
	){
	}
}