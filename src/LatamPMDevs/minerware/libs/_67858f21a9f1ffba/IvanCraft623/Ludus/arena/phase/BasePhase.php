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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena\phase;

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena\ArenaEventHandler;
use pocketmine\player\Player;

/**
 * Optional defaults for an {@see ArenaPhase}: nobody can join, everything is forbidden and nothing happens.
 * Override only what makes your phase different.
 */
abstract class BasePhase implements ArenaPhase{

	public function isJoinable() : bool{
		return false;
	}

	public function getPolicy() : PhasePolicy{
		return PhasePolicy::LOCKED();
	}

	public function getEventHandler() : ?ArenaEventHandler{
		return null;
	}

	public function start() : void{
	}

	public function onPlayerJoin(Player $player) : void{
	}

	public function onPlayerLeave(Player $player) : void{
	}

	public function onSpectatorJoin(Player $player) : void{
	}

	public function onSpectatorLeave(Player $player) : void{
	}

	public function tick(int $elapsedTicks) : ?ArenaPhase{
		return null;
	}

	public function stop() : void{
	}
}