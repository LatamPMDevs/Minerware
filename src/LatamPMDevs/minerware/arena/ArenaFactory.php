<?php

/*
 *  ███╗   ███╗██╗███╗   ██╗███████╗██████╗ ██╗    ██╗ █████╗ ██████╗ ███████╗
 *  ████╗ ████║██║████╗  ██║██╔════╝██╔══██╗██║    ██║██╔══██╗██╔══██╗██╔════╝
 *  ██╔████╔██║██║██╔██╗ ██║█████╗  ██████╔╝██║ █╗ ██║███████║██████╔╝█████╗
 *  ██║╚██╔╝██║██║██║╚██╗██║██╔══╝  ██╔══██╗██║███╗██║██╔══██║██╔══██╗██╔══╝
 *  ██║ ╚═╝ ██║██║██║ ╚████║███████╗██║  ██║╚███╔███╔╝██║  ██║██║  ██║███████╗
 *  ╚═╝     ╚═╝╚═╝╚═╝  ╚═══╝╚══════╝╚═╝  ╚═╝ ╚══╝╚══╝ ╚═╝  ╚═╝╚═╝  ╚═╝╚══════╝
 *
 * A game written in PHP for PocketMine-MP software.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author LatamPMDevs
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\arena;

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join\ArenaFactory as LudusArenaFactory;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join\ArenaRequest;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join\JoinRefusal;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join\StandardRefusal;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\lobby\ServerLobby;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\map\MapManager;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\option\JoinPreferences;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\world\ArenaWorldManager;
use LatamPMDevs\minerware\map\MinerwareMap;
use pocketmine\world\World;
use Ramsey\Uuid\Uuid;
use function array_rand;
use function count;

/**
 * Opens matches while the server has maps and room for them.
 *
 * @implements LudusArenaFactory<Arena>
 */
final class ArenaFactory implements LudusArenaFactory {

	/**
	 * @param MapManager<MinerwareMap> $maps
	 */
	public function __construct(
		private readonly ArenaServices $services,
		private readonly ArenaWorldManager $worlds,
		private readonly ServerLobby $serverLobby,
		private readonly MapManager $maps
	) {
	}

	public function canCreateArena() : bool {
		return count($this->maps->getMaps()) !== 0;
	}

	public function getMaxGroupSize() : int {
		return Arena::MAX_PLAYERS;
	}

	public function createArena(ArenaRequest $request) : Arena|JoinRefusal {
		if ($request->private) { // there are no private matches
			return StandardRefusal::NO_ARENA_AVAILABLE;
		}

		$map = $this->chooseMap($request->preferences);
		if ($map === null) {
			return StandardRefusal::NO_ARENA_AVAILABLE;
		}

		$uniqueId = Uuid::uuid4();
		$world = $this->worlds->createWorld($uniqueId, $map->getName());

		$world->setTime(World::TIME_NOON);
		$world->stopTime();

		return new Arena($this->services, $uniqueId, $this->serverLobby, $map, $world);
	}

	private function chooseMap(JoinPreferences $preferences) : ?MinerwareMap {
		foreach ([$preferences->getRequired(MinerwareMap::class), $preferences->getPreferred(MinerwareMap::class)] as $maps) {
			if (count($maps) !== 0) {
				return $maps[array_rand($maps)];
			}
		}

		return $this->maps->getRandomMap();
	}
}