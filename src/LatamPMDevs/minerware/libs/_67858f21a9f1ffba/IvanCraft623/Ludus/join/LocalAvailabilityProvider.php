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

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena\Arena;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena\ArenaManager;
use pocketmine\utils\ObjectSet;
use function count;

/**
 * Counts the public matches of this server.
 */
final readonly class LocalAvailabilityProvider implements JoinAvailabilityProvider{

	/**
	 * @param ArenaManager<covariant Arena> $arenaManager
	 */
	public function __construct(
		private ArenaManager $arenaManager,
		private LocalMatchmaker $matchmaker,
		private JoinSettings $settings
	){
	}

	public function getAvailability(?string $filter) : JoinAvailability{
		$preferences = $this->settings->parseFilter($filter);
		if($preferences instanceof JoinRefusal){
			return new JoinAvailability(0, false);
		}

		$players = 0;
		$joinable = $this->matchmaker->canCreateArena();

		foreach($this->arenaManager->getArenas() as $arena){
			if($arena->isPrivate() || !$preferences->isMetBy($arena->getJoinProperties())){
				continue;
			}
			$players += count($arena->getPlayers()->getActivePlayers());
			$joinable = $joinable || ($this->matchmaker->isAcceptingJoins() && $arena->isJoinable() && $arena->getRemainingSlots() > 0);
		}

		return new JoinAvailability($players, $joinable);
	}

	public function getChangeHooks() : ObjectSet{
		return $this->arenaManager->getAvailabilityChangeHooks();
	}
}