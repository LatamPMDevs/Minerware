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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\world;

use InvalidArgumentException;
use pocketmine\entity\Location;
use pocketmine\math\Vector3;
use pocketmine\world\World;
use function array_key_exists;
use function is_finite;
use function is_float;
use function is_int;

/**
 * Where a player appears and where they look, in any world.
 */
final readonly class SpawnPoint{

	private const KEY_X = "x";
	private const KEY_Y = "y";
	private const KEY_Z = "z";
	private const KEY_YAW = "yaw";
	private const KEY_PITCH = "pitch";

	public function __construct(
		public float $x,
		public float $y,
		public float $z,
		public float $yaw = 0.0,
		public float $pitch = 0.0
	){
		if(!is_finite($x) || !is_finite($y) || !is_finite($z) || !is_finite($yaw) || !is_finite($pitch)){
			throw new InvalidArgumentException("SpawnPoint coordinates and rotation must be finite numbers");
		}
	}

	public static function fromLocation(Location $location) : self{
		return new self($location->x, $location->y, $location->z, $location->yaw, $location->pitch);
	}

	public static function fromVector3(Vector3 $vector, float $yaw = 0.0, float $pitch = 0.0) : self{
		return new self($vector->x, $vector->y, $vector->z, $yaw, $pitch);
	}

	/**
	 * Parses a spawn point from an array with its `x`, `y`, `z` and, if it has them, `yaw` and `pitch`.
	 *
	 * @param array<mixed> $data
	 */
	public static function fromArray(array $data) : self{
		return new self(
			self::readNumber($data, self::KEY_X),
			self::readNumber($data, self::KEY_Y),
			self::readNumber($data, self::KEY_Z),
			self::readOptionalNumber($data, self::KEY_YAW, 0.0),
			self::readOptionalNumber($data, self::KEY_PITCH, 0.0)
		);
	}

	public function toLocation(World $world) : Location{
		return new Location($this->x, $this->y, $this->z, $world, $this->yaw, $this->pitch);
	}

	public function toVector3() : Vector3{
		return new Vector3($this->x, $this->y, $this->z);
	}

	/**
	 * @return array{x: float, y: float, z: float, yaw: float, pitch: float}
	 */
	public function toArray() : array{
		return [
			self::KEY_X => $this->x,
			self::KEY_Y => $this->y,
			self::KEY_Z => $this->z,
			self::KEY_YAW => $this->yaw,
			self::KEY_PITCH => $this->pitch,
		];
	}

	/**
	 * @param array<mixed> $data
	 */
	private static function readNumber(array $data, string $key) : float{
		if(!array_key_exists($key, $data)){
			throw new InvalidArgumentException("Missing coordinate '$key'");
		}

		$value = $data[$key];
		if(!is_int($value) && !is_float($value)){
			throw new InvalidArgumentException("Coordinate '$key' must be numeric");
		}

		return (float) $value;
	}

	/**
	 * @param array<mixed> $data
	 */
	private static function readOptionalNumber(array $data, string $key, float $default) : float{
		if(!array_key_exists($key, $data)){
			return $default;
		}

		$value = $data[$key];
		if(!is_int($value) && !is_float($value)){
			throw new InvalidArgumentException("Field '$key' must be numeric");
		}

		return (float) $value;
	}
}