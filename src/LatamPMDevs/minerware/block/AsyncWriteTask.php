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
use pocketmine\scheduler\AsyncTask;
use pocketmine\thread\NonThreadSafeValue;
use pocketmine\world\format\io\FastChunkSerializer;
use pocketmine\world\World;

/**
 * Writes blocks in a copy of their chunks, which then takes the place of the original.
 *
 * @phpstan-import-type BlockPosHash from World
 * @phpstan-import-type ChunkPosHash from World
 */
final class AsyncWriteTask extends AsyncTask {

	private const TLS_KEY_CHANGES = "changes";
	private const TLS_KEY_ON_WRITTEN = "onWritten";

	/** @var NonThreadSafeValue<array<ChunkPosHash, array<BlockPosHash, int>>> chunk hash => block hash => state ID */
	private readonly NonThreadSafeValue $statesByChunk;

	/** @var NonThreadSafeValue<array<ChunkPosHash, string>> chunk hash => its blocks */
	private readonly NonThreadSafeValue $chunks;

	/**
	 * @param Closure(?BlockChanges) : void $onWritten
	 */
	public function __construct(BlockChanges $changes, Closure $onWritten) {
		$world = $changes->getWorld();
		$statesByChunk = $changes->getStatesByChunk();
		$chunks = [];

		foreach ($statesByChunk as $chunkHash => $_) {
			World::getXZ($chunkHash, $chunkX, $chunkZ);
			$chunk = $world->loadChunk($chunkX, $chunkZ);
			if ($chunk !== null) {
				$chunks[$chunkHash] = FastChunkSerializer::serializeTerrain($chunk);
			}
		}

		$this->statesByChunk = new NonThreadSafeValue($statesByChunk);
		$this->chunks = new NonThreadSafeValue($chunks);
		$this->storeLocal(self::TLS_KEY_CHANGES, $changes);
		$this->storeLocal(self::TLS_KEY_ON_WRITTEN, $onWritten);
	}

	public function onRun() : void {
		$statesByChunk = $this->statesByChunk->deserialize();
		$chunks = [];
		$oldStates = [];

		foreach ($this->chunks->deserialize() as $chunkHash => $serializedChunk) {
			$chunk = FastChunkSerializer::deserializeTerrain($serializedChunk);

			$oldStates += BlockChanges::writeStates($chunk, $statesByChunk[$chunkHash]);
			$chunks[$chunkHash] = FastChunkSerializer::serializeTerrain($chunk);
		}

		$this->setResult([$chunks, $oldStates]);
	}

	public function onCompletion() : void {
		/** @var BlockChanges $changes */
		$changes = $this->fetchLocal(self::TLS_KEY_CHANGES);
		/** @var Closure(?BlockChanges) : void $onWritten */
		$onWritten = $this->fetchLocal(self::TLS_KEY_ON_WRITTEN);
		$world = $changes->getWorld();
		if (!$world->isLoaded()) {
			$onWritten(null);
			return;
		}

		/** @var array{array<ChunkPosHash, string>, array<BlockPosHash, int>} $result */
		$result = $this->getResult();
		[$chunks, $oldStates] = $result;

		$statesByChunk = $changes->getStatesByChunk();
		foreach ($chunks as $chunkHash => $serializedChunk) {
			World::getXZ($chunkHash, $chunkX, $chunkZ);
			$oldChunk = $world->loadChunk($chunkX, $chunkZ);
			if ($oldChunk !== null) {
				BlockChanges::closeTiles($oldChunk, $statesByChunk[$chunkHash]);
			}
			$world->setChunk($chunkX, $chunkZ, FastChunkSerializer::deserializeTerrain($serializedChunk));
		}
		$changes->createTiles();

		$onWritten(BlockChanges::fromStates($world, $oldStates));
	}
}
