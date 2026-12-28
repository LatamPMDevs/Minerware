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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\gameplay\spawn;

use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\arena\ArenaPlayers;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\world\SpawnPoint;
use pocketmine\entity\Location;
use pocketmine\player\Player;
use pocketmine\world\World;
use function array_rand;
use function count;
use function min;
use const INF;

/**
 * The spawn that is farthest from everyone else who is playing, so players are spread over the map and nobody appears next
 * to a rival. If several are as far, one of them at random. Teleport each player before choosing for the next one.
 */
final class FarthestSpawnSelector implements SpawnSelector{

	/**
	 * @param ArenaPlayers               $players who is in the arena
	 * @param non-empty-list<SpawnPoint> $spawns
	 */
	public function __construct(
		private readonly ArenaPlayers $players,
		private readonly World $world,
		private readonly array $spawns
	){
		if(count($spawns) === 0){
			throw new InvalidArgumentException("At least one spawn is required");
		}
	}

	public function selectSpawn(Player $player) : Location{
		$farthest = $this->spawns;
		$farthestDistance = -1.0;

		foreach($this->spawns as $spawn){
			$distance = $this->getDistanceToNearestPlayer($spawn, $player);
			if($distance > $farthestDistance){
				$farthest = [$spawn];
				$farthestDistance = $distance;
			}elseif($distance === $farthestDistance){
				$farthest[] = $spawn;
			}
		}

		return $farthest[array_rand($farthest)]->toLocation($this->world);
	}

	/**
	 * Squared, because it is only compared with others.
	 */
	private function getDistanceToNearestPlayer(SpawnPoint $spawn, Player $except) : float{
		$position = $spawn->toVector3();
		$nearest = INF;

		foreach($this->players->getActivePlayers() as $player){
			if($player !== $except && $player->getWorld() === $this->world){
				$nearest = min($nearest, $position->distanceSquared($player->getPosition()));
			}
		}

		return $nearest;
	}
}