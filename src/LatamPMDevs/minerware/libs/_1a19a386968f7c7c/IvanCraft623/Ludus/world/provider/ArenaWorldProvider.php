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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\world\provider;

use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\world\ArenaWorldManager;
use pocketmine\world\format\io\ChunkData;
use pocketmine\world\format\io\LoadedChunkData;
use pocketmine\world\format\io\WorldData;
use pocketmine\world\format\io\WritableWorldProvider;
use pocketmine\world\World;
use function count;

/**
 * The world of a match. It lives in memory: chunks come from the map, and those that changed are kept as a
 * {@see ChunkCopy} until the world is closed.
 *
 * @internal used by {@see ArenaWorldManager}
 */
abstract class ArenaWorldProvider implements WritableWorldProvider{

	/** @var array<int, ChunkCopy> World::chunkHash() => how the match left it */
	private array $copies = [];

	public function __construct(
		private readonly string $path,
		private readonly WorldData $worldData
	){
	}

	/**
	 * Returns a chunk as it is before the match, or null if PocketMine has to generate it.
	 */
	abstract protected function loadOriginalChunk(int $chunkX, int $chunkZ) : ?ChunkData;

	/**
	 * Whether a chunk has entities before the match. If they are gone, the chunk changed.
	 */
	abstract protected function hasOriginalEntities(int $chunkX, int $chunkZ) : bool;

	public function getPath() : string{
		return $this->path;
	}

	public function getWorldData() : WorldData{
		return $this->worldData;
	}

	public function loadChunk(int $chunkX, int $chunkZ) : ?LoadedChunkData{
		$copy = $this->copies[World::chunkHash($chunkX, $chunkZ)] ?? null;
		$chunk = $copy !== null ? $copy->toChunkData() : $this->loadOriginalChunk($chunkX, $chunkZ);

		return $chunk === null ? null : new LoadedChunkData($chunk, false, LoadedChunkData::FIXER_FLAG_NONE);
	}

	/**
	 * Keeps a copy of a chunk if the match changed it. PocketMine-MP does not say if a tile or an entity changed, so a
	 * chunk with any of them is always kept.
	 */
	public function saveChunk(int $chunkX, int $chunkZ, ChunkData $chunkData, int $dirtyFlags) : void{
		$hash = World::chunkHash($chunkX, $chunkZ);
		if(
			$dirtyFlags !== 0 ||
			isset($this->copies[$hash]) ||
			count($chunkData->getTileNBT()) !== 0 ||
			count($chunkData->getEntityNBT()) !== 0 ||
			$this->hasOriginalEntities($chunkX, $chunkZ)
		){
			$this->copies[$hash] = new ChunkCopy($chunkData);
		}
	}

	/**
	 * How many chunks the match changed and are kept as a copy.
	 */
	public function getCopyCount() : int{
		return count($this->copies);
	}

	public function doGarbageCollection() : void{
	}

	public function close() : void{
		$this->copies = [];
	}
}