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

/**
 * A match of this server, to watch it. Players leave the match they are in.
 */
final readonly class SpectatorDestination implements JoinDestination{

	/**
	 * @param ArenaManager<covariant Arena> $arenaManager
	 */
	public function __construct(
		private ArenaManager $arenaManager,
		private Arena $arena
	){
	}

	public function send(array $players) : JoinResult|JoinRefusal{
		if(!$this->arena->getLifecycle()->isOpen() || !$this->arena->isSpectatable()){
			return StandardRefusal::NOT_SPECTATABLE;
		}

		$added = 0;
		foreach($players as $player){
			if($this->arena->getPlayers()->contains($player)){
				continue;
			}

			$this->arenaManager->getArenaByPlayer($player)?->removePlayerWithoutTeleport($player);
			if(!$this->arena->addSpectator($player)){
				return StandardRefusal::NOT_SPECTATABLE;
			}
			$added++;
		}

		return $added === 0 ? JoinResult::ALREADY_IN_ARENA : JoinResult::SPECTATING;
	}
}