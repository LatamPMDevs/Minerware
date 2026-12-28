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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\world\template;

use Closure;
use Generator;
use LogicException;
use pocketmine\world\format\io\ChunkData;
use pocketmine\world\format\io\WorldData;
use pocketmine\world\format\io\WorldProvider;
use pocketmine\world\World;
use function count;

/**
 * The original of a map, which is opened once and never changes. The worlds of the matches read from it.
 *
 * @internal used by {@see WorldTemplateManager}
 */
final class WorldTemplate{

	/** @var array<int, ChunkData> World::chunkHash() => pristine chunk. Those outside the map are not remembered */
	private array $chunks = [];

	private int $activeUsers = 0;

	private bool $retired = false;

	private bool $deleteStorageOnClose = false;

	private bool $closed = false;

	/**
	 * @param ?Closure() : void $cleanupStorage deletes extracted cache directory when retired with deletion enabled
	 */
	public function __construct(
		private readonly WorldProvider $provider,
		private readonly string $sourceKey = "",
		private readonly ?Closure $cleanupStorage = null
	){
	}

	public function getSourceKey() : string{
		return $this->sourceKey;
	}

	public function getWorldData() : WorldData{
		return $this->provider->getWorldData();
	}

	public function getMinY() : int{
		return $this->provider->getWorldMinY();
	}

	public function getMaxY() : int{
		return $this->provider->getWorldMaxY();
	}

	public function getChunk(int $chunkX, int $chunkZ) : ?ChunkData{
		if($this->closed){
			throw new LogicException("Cannot load chunk from a closed WorldTemplate");
		}

		$hash = World::chunkHash($chunkX, $chunkZ);

		if(isset($this->chunks[$hash])){
			return $this->chunks[$hash];
		}

		$chunk = $this->provider->loadChunk($chunkX, $chunkZ)?->getData();
		if($chunk !== null){
			$this->chunks[$hash] = $chunk;
		}

		return $chunk;
	}

	/**
	 * How many chunks of the map are in memory. It never goes over the size of the map.
	 */
	public function getLoadedChunkCount() : int{
		return count($this->chunks);
	}

	/**
	 * @return Generator<array{int, int}, ChunkData, void, void>
	 */
	public function getAllChunks() : Generator{
		if($this->closed){
			throw new LogicException("Cannot iterate chunks from a closed WorldTemplate");
		}

		foreach($this->provider->getAllChunks() as $xz => $loaded){
			yield $xz => $loaded->getData();
		}
	}

	public function calculateChunkCount() : int{
		return $this->provider->calculateChunkCount();
	}

	public function retain() : void{
		$this->activeUsers++;
	}

	public function release() : void{
		$this->activeUsers--;
		$this->closeIfUnused();
	}

	/**
	 * No new world will use this one. It closes once those that do are unloaded.
	 *
	 * @param bool $deleteStorage true when replaced by a newer archive or deleted; false on normal server shutdown
	 */
	public function retire(bool $deleteStorage = false) : void{
		$this->retired = true;
		if($deleteStorage){
			$this->deleteStorageOnClose = true;
		}

		$this->closeIfUnused();
	}

	public function isClosed() : bool{
		return $this->closed;
	}

	private function close() : void{
		if($this->closed){
			return;
		}

		$this->closed = true;
		$this->chunks = [];
		$this->provider->close();

		if($this->deleteStorageOnClose && $this->cleanupStorage !== null){
			($this->cleanupStorage)();
		}
	}

	private function closeIfUnused() : void{
		if($this->retired && $this->activeUsers <= 0){
			$this->close();
		}
	}
}