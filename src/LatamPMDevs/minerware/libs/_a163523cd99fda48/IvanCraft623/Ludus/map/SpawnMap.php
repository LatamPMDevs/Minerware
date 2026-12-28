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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\map;

use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\world\SpawnPoint;
use function array_map;
use function array_values;
use function count;
use function is_array;
use function is_string;

/**
 * A {@see Map} with only a name and where players appear. If your maps have anything else, write your own class.
 */
final readonly class SpawnMap implements Map{

	private const KEY_NAME = "name";
	private const KEY_SPAWNS = "spawns";

	/**
	 * @param non-empty-list<SpawnPoint> $spawns
	 */
	public function __construct(
		public string $name,
		public array $spawns
	){
		if($name === ""){
			throw new InvalidArgumentException("Map name must not be empty");
		}
		if(count($spawns) === 0){
			throw new InvalidArgumentException("Map '$name' requires at least one spawn point");
		}
	}

	/**
	 * Reads what {@see self::toArray()} returns.
	 *
	 * @param array<mixed> $data
	 */
	public static function fromArray(array $data) : self{
		$name = $data[self::KEY_NAME] ?? null;
		$spawns = $data[self::KEY_SPAWNS] ?? null;
		if(!is_string($name) || !is_array($spawns) || count($spawns) === 0){
			throw new InvalidArgumentException("A map needs a name and spawns");
		}

		return new self($name, array_map(
			static fn(mixed $spawn) : SpawnPoint => SpawnPoint::fromArray(is_array($spawn) ? $spawn : []),
			array_values($spawns)
		));
	}

	public function getTypeId() : string{
		return self::TYPE_ID;
	}

	public function getName() : string{
		return $this->name;
	}

	public function toArray() : array{
		return [
			self::KEY_NAME => $this->name,
			self::KEY_SPAWNS => array_map(static fn(SpawnPoint $spawn) : array => $spawn->toArray(), $this->spawns)
		];
	}
}