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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\provider;

use Generator;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\ArenaWorldManager;
use Logger;
use pocketmine\world\format\Chunk;
use pocketmine\world\format\io\ChunkData;
use pocketmine\world\format\io\LoadedChunkData;
use pocketmine\world\format\io\WorldData;
use pocketmine\world\World;
use function abs;

/**
 * A world that PocketMine-MP generates around its spawn, with empty space beyond a radius. Without that limit, a player
 * could make the server generate terrain forever.
 *
 * @internal used by {@see ArenaWorldManager::generateWorld()}
 */
final class GeneratedWorldProvider extends ArenaWorldProvider{

	private readonly int $centerChunkX;
	private readonly int $centerChunkZ;

	public function __construct(
		string $path,
		WorldData $worldData,
		private readonly int $radiusChunks
	){
		parent::__construct($path, $worldData);
		$this->centerChunkX = $worldData->getSpawn()->getFloorX() >> Chunk::COORD_BIT_SIZE;
		$this->centerChunkZ = $worldData->getSpawn()->getFloorZ() >> Chunk::COORD_BIT_SIZE;
	}

	protected function loadOriginalChunk(int $chunkX, int $chunkZ) : ?ChunkData{
		$inside = abs($chunkX - $this->centerChunkX) <= $this->radiusChunks && abs($chunkZ - $this->centerChunkZ) <= $this->radiusChunks;

		return $inside ? null : new ChunkData([], true, [], []);
	}

	protected function hasOriginalEntities(int $chunkX, int $chunkZ) : bool{
		return false;
	}

	public function getWorldMinY() : int{
		return World::Y_MIN;
	}

	public function getWorldMaxY() : int{
		return World::Y_MAX;
	}

	/**
	 * @return Generator<array{int, int}, LoadedChunkData, void, void> nothing: no chunk exists before the match
	 */
	public function getAllChunks(bool $skipCorrupted = false, ?Logger $logger = null) : Generator{
		yield from [];
	}

	public function calculateChunkCount() : int{
		return 0;
	}
}