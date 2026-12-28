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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\world\provider;

use Generator;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\world\ArenaWorldManager;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\world\template\WorldTemplate;
use Logger;
use pocketmine\utils\Utils;
use pocketmine\world\format\io\ChunkData;
use pocketmine\world\format\io\LoadedChunkData;
use function count;

/**
 * A copy of a {@see WorldTemplate}, with empty space around it.
 *
 * @internal used by {@see ArenaWorldManager::createWorld()}
 */
final class TemplateWorldProvider extends ArenaWorldProvider{

	private bool $closed = false;

	public function __construct(
		string $path,
		string $mapName,
		private readonly WorldTemplate $template
	){
		parent::__construct($path, ArenaWorldData::copy($mapName, $template->getWorldData()));
		$template->retain();
	}

	protected function loadOriginalChunk(int $chunkX, int $chunkZ) : ChunkData{
		$chunk = $this->template->getChunk($chunkX, $chunkZ);

		return $chunk === null ? new ChunkData([], true, [], []) : self::cloneChunk($chunk);
	}

	protected function hasOriginalEntities(int $chunkX, int $chunkZ) : bool{
		return count($this->template->getChunk($chunkX, $chunkZ)?->getEntityNBT() ?? []) !== 0;
	}

	public function getWorldMinY() : int{
		return $this->template->getMinY();
	}

	public function getWorldMaxY() : int{
		return $this->template->getMaxY();
	}

	/**
	 * @return Generator<array{int, int}, LoadedChunkData, void, void> the chunks of the map, without the changes of the match
	 */
	public function getAllChunks(bool $skipCorrupted = false, ?Logger $logger = null) : Generator{
		foreach($this->template->getAllChunks() as $xz => $chunk){
			yield $xz => new LoadedChunkData(self::cloneChunk($chunk), false, LoadedChunkData::FIXER_FLAG_NONE);
		}
	}

	public function calculateChunkCount() : int{
		return $this->template->calculateChunkCount();
	}

	public function close() : void{
		if($this->closed){
			return;
		}

		$this->closed = true;
		parent::close();
		$this->template->release();
	}

	/**
	 * The copy always says it is populated, so PocketMine-MP never generates anything on a map.
	 */
	private static function cloneChunk(ChunkData $chunk) : ChunkData{
		return new ChunkData(
			Utils::cloneObjectArray($chunk->getSubChunks()),
			true,
			Utils::cloneObjectArray($chunk->getEntityNBT()),
			Utils::cloneObjectArray($chunk->getTileNBT())
		);
	}
}