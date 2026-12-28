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

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\JoinAvailability;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\JoinAvailabilityProvider;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\JoinRefusal;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\JoinSettings;
use pocketmine\utils\ObjectSet;

/**
 * Counts the players of a game on every server, for the signs and NPCs of a lobby.
 */
final readonly class NetworkAvailabilityProvider implements JoinAvailabilityProvider{

	public function __construct(
		private string $gameId,
		private GameDirectory $directory,
		private JoinSettings $settings
	){
	}

	public function getAvailability(?string $filter) : JoinAvailability{
		$preferences = $this->settings->parseFilter($filter);
		if($preferences instanceof JoinRefusal){
			return new JoinAvailability(0, false);
		}

		$players = 0;
		$joinable = false;

		foreach($this->directory->getServers($this->gameId) as $server){
			$joinable = $joinable || $server->canCreateArena($preferences);
			foreach($server->status->arenas as $arena){
				if($arena->private || !$preferences->isMetBy($arena->properties)){
					continue;
				}
				$players += $arena->playerCount;
				$joinable = $joinable || ($arena->joinable && $arena->remainingSlots > 0);
			}
		}

		return new JoinAvailability($players, $joinable);
	}

	public function getChangeHooks() : ObjectSet{
		return $this->directory->getChangeHooks();
	}
}