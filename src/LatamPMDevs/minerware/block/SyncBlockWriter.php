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

namespace LatamPMDevs\minerware\block;

use Closure;
use pocketmine\world\World;

/**
 * Writes the blocks at once, straight into the chunks.
 */
final class SyncBlockWriter implements BlockWriter {

	public function write(BlockChanges $changes, Closure $onWritten) : void {
		$world = $changes->getWorld();
		if (!$world->isLoaded()) {
			$onWritten(null);
			return;
		}

		$oldStates = [];

		foreach ($changes->getStatesByChunk() as $chunkHash => $states) {
			World::getXZ($chunkHash, $chunkX, $chunkZ);
			$chunk = $world->loadChunk($chunkX, $chunkZ);
			if ($chunk === null) {
				continue;
			}

			BlockChanges::closeTiles($chunk, $states);
			$oldStates += BlockChanges::writeStates($chunk, $states);
			$chunk->setLightPopulated(false);
			$world->setChunk($chunkX, $chunkZ, $chunk); // tells the players and forgets the cached blocks
		}
		$changes->createTiles();

		$onWritten(BlockChanges::fromStates($world, $oldStates));
	}
}
