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

use pocketmine\nbt\BigEndianNbtSerializer;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\TreeRoot;
use pocketmine\utils\AssumptionFailedError;
use pocketmine\world\format\Chunk;
use pocketmine\world\format\io\ChunkData;
use pocketmine\world\format\io\FastChunkSerializer;
use function array_map;
use function count;
use function zlib_decode;
use function zlib_encode;
use const ZLIB_ENCODING_RAW;

/**
 * A chunk that a match changed, compressed. It takes about a hundredth of the memory of a loaded chunk.
 *
 * @internal used by {@see ArenaWorldProvider}
 */
final class ChunkCopy{

	private const COMPRESSION_LEVEL = 1;

	private readonly string $terrain;
	private readonly string $entities;
	private readonly string $tiles;

	public function __construct(ChunkData $chunk){
		$this->terrain = self::compress(FastChunkSerializer::serializeTerrain(new Chunk($chunk->getSubChunks(), $chunk->isPopulated())));
		$this->entities = self::compressTags($chunk->getEntityNBT());
		$this->tiles = self::compressTags($chunk->getTileNBT());
	}

	public function toChunkData() : ChunkData{
		$chunk = FastChunkSerializer::deserializeTerrain(self::decompress($this->terrain));

		return new ChunkData($chunk->getSubChunks(), $chunk->isPopulated(), self::decompressTags($this->entities), self::decompressTags($this->tiles));
	}

	/**
	 * @param array<CompoundTag> $tags
	 */
	private static function compressTags(array $tags) : string{
		if(count($tags) === 0){
			return "";
		}

		return self::compress((new BigEndianNbtSerializer())->writeMultiple(array_map(static fn(CompoundTag $tag) => new TreeRoot($tag), $tags)));
	}

	/**
	 * @return list<CompoundTag>
	 */
	private static function decompressTags(string $data) : array{
		if($data === ""){
			return [];
		}

		$tags = [];
		foreach((new BigEndianNbtSerializer())->readMultiple(self::decompress($data)) as $root){
			$tags[] = $root->mustGetCompoundTag();
		}

		return $tags;
	}

	private static function compress(string $data) : string{
		$compressed = zlib_encode($data, ZLIB_ENCODING_RAW, self::COMPRESSION_LEVEL);
		if($compressed === false){
			throw new AssumptionFailedError("zlib can compress any string");
		}

		return $compressed;
	}

	private static function decompress(string $data) : string{
		$decompressed = zlib_decode($data);
		if($decompressed === false){
			throw new AssumptionFailedError("This was compressed by compress()");
		}

		return $decompressed;
	}
}