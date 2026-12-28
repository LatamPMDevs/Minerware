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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join;

use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\arena\Arena;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\arena\ArenaManager;
use Logger;
use function count;

/**
 * A match that was created for whoever goes to it, so it closes if nobody enters.
 */
final readonly class NewArenaDestination implements JoinDestination{

	/**
	 * @param ArenaManager<covariant Arena> $arenaManager
	 */
	public function __construct(
		private ArenaManager $arenaManager,
		private Arena $arena,
		private Logger $logger
	){
	}

	public function send(array $players) : JoinResult|JoinRefusal{
		$result = (new ArenaDestination($this->arenaManager, $this->arena))->send($players);
		if($result === JoinResult::JOINED || count($this->arena->getPlayers()) !== 0){
			return $result;
		}

		$this->arena->close();
		$this->logger->error("Nobody could enter a new " . $this->arena::class . ". Check that it lets them in and has a place to spawn them");

		return StandardRefusal::ERROR;
	}
}