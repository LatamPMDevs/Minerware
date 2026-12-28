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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join;

/**
 * What a group is waiting for, and who is looking for it.
 *
 * @internal used by {@see JoinService}
 */
final readonly class OngoingSearch{

	/**
	 * @param float $expiresAt in seconds of the clock of the service
	 */
	public function __construct(
		public JoinService $service,
		public JoinRequest $request,
		public float $expiresAt
	){
	}
}