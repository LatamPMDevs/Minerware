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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join;

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\arena\Arena;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\arena\ArenaManager;

/**
 * Another server, reached with PocketMine-MP's transfer. Players leave the match they are in first, so it doesn't wait for
 * them as if they had disconnected. If your servers are behind a proxy, write a {@see JoinDestination} that asks the proxy.
 */
final readonly class ServerDestination implements JoinDestination{

	/**
	 * @param ArenaManager<covariant Arena> $arenaManager
	 */
	public function __construct(
		private ArenaManager $arenaManager,
		private string $address,
		private int $port
	){
	}

	public function send(array $players) : JoinResult|JoinRefusal{
		$transferredCount = 0;

		foreach($players as $player){
			$this->arenaManager->getArenaByPlayer($player)?->removePlayerWithoutTeleport($player);
			if($player->transfer($this->address, $this->port)){
				$transferredCount++;
			}
		}

		return $transferredCount === 0 ? StandardRefusal::ERROR : JoinResult::TRANSFERRED; // another plugin can stop them
	}
}