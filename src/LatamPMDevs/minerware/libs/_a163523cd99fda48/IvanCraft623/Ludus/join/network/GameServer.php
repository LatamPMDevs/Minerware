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

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network\message\GameAnnouncement;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network\message\ServerStatus;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\option\JoinOptionList;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\option\JoinPreferences;

/**
 * A server of a game, as {@see GameDirectory} knows it.
 */
final readonly class GameServer{

	/**
	 * @param ?GameAnnouncement $announcement null if it has not arrived yet
	 */
	public function __construct(
		public ServerStatus $status,
		public ?GameAnnouncement $announcement
	){
	}

	/**
	 * Whether a group could get a new match there. Without its announcement, only the server knows if it has what they ask for.
	 */
	public function canCreateArena(JoinPreferences $preferences, int $groupSize = 1) : bool{
		if(!$this->status->canCreateArena){
			return false;
		}

		return $this->announcement === null || (
			$groupSize <= $this->announcement->maxGroupSize &&
			(new JoinOptionList($this->announcement->options))->resolvePreferences($preferences) !== null
		);
	}
}