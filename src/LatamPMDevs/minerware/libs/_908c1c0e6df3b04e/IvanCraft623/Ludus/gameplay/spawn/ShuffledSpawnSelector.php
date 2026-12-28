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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\gameplay\spawn;

use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\SpawnPoint;
use pocketmine\entity\Location;
use pocketmine\player\Player;
use pocketmine\world\World;
use function array_pop;
use function count;
use function shuffle;

/**
 * Random spawns, without repeating one until all of them have been used.
 */
final class ShuffledSpawnSelector implements SpawnSelector{

	/** @var list<SpawnPoint> spawns nobody has got yet in this round */
	private array $remainingSpawns = [];

	/**
	 * @param non-empty-list<SpawnPoint> $spawns
	 */
	public function __construct(
		private readonly World $world,
		private readonly array $spawns
	){
		if(count($spawns) === 0){
			throw new InvalidArgumentException("At least one spawn is required");
		}
	}

	public function selectSpawn(Player $player) : Location{
		if(count($this->remainingSpawns) === 0){
			$this->remainingSpawns = $this->spawns;
			shuffle($this->remainingSpawns);
		}

		return array_pop($this->remainingSpawns)->toLocation($this->world);
	}
}