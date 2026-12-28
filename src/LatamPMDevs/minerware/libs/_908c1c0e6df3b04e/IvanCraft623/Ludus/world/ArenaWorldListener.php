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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world;

use pocketmine\event\Listener;
use pocketmine\event\world\ChunkUnloadEvent;

/**
 * Keeps what a match changed in a chunk that is about to unload. PocketMine-MP only does it for worlds with autosave,
 * which would also save every loaded chunk of every match every few minutes.
 *
 * @internal used by {@see ArenaWorldManager}
 */
final class ArenaWorldListener implements Listener{

	public function __construct(
		private readonly ArenaWorldManager $arenaWorldManager
	){
	}

	/**
	 * @priority MONITOR
	 */
	public function onChunkUnload(ChunkUnloadEvent $event) : void{
		$this->arenaWorldManager->saveChunk($event->getWorld(), $event->getChunkX(), $event->getChunkZ(), $event->getChunk());
	}
}