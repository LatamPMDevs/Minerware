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

namespace LatamPMDevs\minerware\map;

use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\config\ConfigReader;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\config\InvalidConfigException;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\map\Map;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\SpawnPoint;
use LatamPMDevs\minerware\arena\PlayableArea;
use pocketmine\math\Vector3;
use function abs;
use function array_map;
use function array_values;
use function count;
use function intdiv;
use function is_array;

/**
 * A square platform in the air, with some mini platforms on it, and where players appear.
 *
 * @phpstan-type PositionData array{x: float|int, y: float|int, z: float|int}
 * @phpstan-type MapData array{
 * 	name: string,
 * 	platform: array{corner1: PositionData, corner2: PositionData},
 * 	spawns: non-empty-list<PositionData>,
 * 	cages: array{winners: PositionData, losers: PositionData}
 * }
 */
final class MinerwareMap implements Map {

	public const PLATFORM_SIZE = 24; //blocks per side
	public const PLAYABLE_HEIGHT = 30; //blocks above the platform

	private const MINI_PLATFORMS_PER_SIDE = 3;
	private const MINI_PLATFORM_SIZE = 2; //blocks per side
	private const MINI_PLATFORM_MARGIN = 3; //blocks to the edge of the platform

	private const KEY_NAME = "name";
	private const KEY_PLATFORM = "platform";
	private const KEY_PLATFORM_CORNER1 = "corner1";
	private const KEY_PLATFORM_CORNER2 = "corner2";
	private const KEY_SPAWNS = "spawns";
	private const KEY_CAGES = "cages";
	private const KEY_CAGES_WINNERS = "winners";
	private const KEY_CAGES_LOSERS = "losers";

	/** @var non-empty-list<SpawnPoint> */
	private readonly array $spawns;

	private readonly Vector3 $platformMinPos;

	private readonly Vector3 $platformMaxPos;

	/** @var list<list<Vector3>> */
	private readonly array $miniPlatforms;

	private readonly PlayableArea $defaultPlayableArea;

	/**
	 * @param Vector3 $platformCorner1 one corner of the platform, and then the opposite one
	 * @param array<SpawnPoint> $spawns
	 * @param Vector3 $winnersCage the center of its floor
	 * @param Vector3 $losersCage the center of its floor
	 * @throws InvalidArgumentException if no match can be played on a map like this
	 */
	public function __construct(
		private readonly string $name,
		Vector3 $platformCorner1,
		Vector3 $platformCorner2,
		array $spawns,
		private readonly Vector3 $winnersCage,
		private readonly Vector3 $losersCage
	) {
		if ($name === "") {
			throw new InvalidArgumentException("The map has no name");
		}
		if (count($spawns) === 0) {
			throw new InvalidArgumentException("The map has no spawns");
		}
		if (!self::isPlatform($platformCorner1, $platformCorner2)) {
			$size = self::PLATFORM_SIZE;
			throw new InvalidArgumentException("The platform must be {$size}x{$size} blocks, with both corners at the same height");
		}

		$this->spawns = array_values($spawns);
		$this->platformMinPos = Vector3::minComponents($platformCorner1, $platformCorner2);
		$this->platformMaxPos = Vector3::maxComponents($platformCorner1, $platformCorner2);

		$this->miniPlatforms = self::createMiniPlatforms($this->platformMinPos);
		$this->defaultPlayableArea = PlayableArea::cuboid($this->platformMinPos, $this->platformMaxPos->up(self::PLAYABLE_HEIGHT));
	}

	/**
	 * Whether there can be a platform between these two corners: it has to be flat and have the right size.
	 */
	public static function isPlatform(Vector3 $corner1, Vector3 $corner2) : bool {
		$distance = self::PLATFORM_SIZE - 1;

		return abs($corner1->getFloorX() - $corner2->getFloorX()) === $distance
			&& abs($corner1->getFloorZ() - $corner2->getFloorZ()) === $distance
			&& $corner1->getFloorY() === $corner2->getFloorY();
	}

	/**
	 * Reads what {@see self::toArray()} returns.
	 *
	 * @param array<mixed> $data still unchecked
	 * @throws InvalidArgumentException
	 * @throws InvalidConfigException
	 */
	public static function fromArray(array $data) : self {
		$reader = new ConfigReader($data);
		$platform = $reader->readSection(self::KEY_PLATFORM);
		$cages = $reader->readSection(self::KEY_CAGES);
		$map = new self(
			$reader->readString(self::KEY_NAME),
			$platform->readVector3(self::KEY_PLATFORM_CORNER1),
			$platform->readVector3(self::KEY_PLATFORM_CORNER2),
			array_map(
				static fn (mixed $spawn) : SpawnPoint => SpawnPoint::fromArray(is_array($spawn) ? $spawn : []),
				$reader->readArray(self::KEY_SPAWNS)
			),
			$cages->readVector3(self::KEY_CAGES_WINNERS),
			$cages->readVector3(self::KEY_CAGES_LOSERS)
		);
		$reader->assertNoUnknownKeys();

		return $map;
	}

	/**
	 * @return MapData
	 */
	public function toArray() : array {
		return [
			self::KEY_NAME => $this->name,
			self::KEY_PLATFORM => [
				self::KEY_PLATFORM_CORNER1 => self::vectorToArray($this->platformMinPos),
				self::KEY_PLATFORM_CORNER2 => self::vectorToArray($this->platformMaxPos)
			],
			self::KEY_SPAWNS => array_map(static fn (SpawnPoint $spawn) : array => self::vectorToArray($spawn->toVector3()), $this->spawns),
			self::KEY_CAGES => [
				self::KEY_CAGES_WINNERS => self::vectorToArray($this->winnersCage),
				self::KEY_CAGES_LOSERS => self::vectorToArray($this->losersCage)
			]
		];
	}

	/**
	 * @return PositionData what {@see ConfigReader::readVector3()} and {@see SpawnPoint::fromArray()} read
	 */
	private static function vectorToArray(Vector3 $vector) : array {
		return ["x" => $vector->x, "y" => $vector->y, "z" => $vector->z];
	}

	public function getTypeId() : string {
		return self::TYPE_ID;
	}

	public function getName() : string {
		return $this->name;
	}

	public function getPlatformMinPos() : Vector3 {
		return $this->platformMinPos;
	}

	public function getPlatformMaxPos() : Vector3 {
		return $this->platformMaxPos;
	}

	/**
	 * The platform and the space above it, excluding the surrounding scenery.
	 */
	public function getDefaultPlayableArea() : PlayableArea {
		return $this->defaultPlayableArea;
	}

	/**
	 * The middle of the platform, where its four central blocks meet.
	 */
	public function getCenter() : Vector3 {
		return $this->platformMinPos->add(self::PLATFORM_SIZE / 2, 0, self::PLATFORM_SIZE / 2);
	}

	/**
	 * Returns the blocks of each mini platform, which are right above the platform.
	 *
	 * @return list<list<Vector3>>
	 */
	public function getMiniPlatforms() : array {
		return $this->miniPlatforms;
	}

	/**
	 * @return list<list<Vector3>>
	 */
	private static function createMiniPlatforms(Vector3 $platformMinPos) : array {
		$spacing = intdiv(self::PLATFORM_SIZE - self::MINI_PLATFORM_MARGIN * 2 - self::MINI_PLATFORM_SIZE, self::MINI_PLATFORMS_PER_SIDE - 1);
		$platforms = [];

		for ($i = 0; $i < self::MINI_PLATFORMS_PER_SIDE ** 2; $i++) {
			$corner = $platformMinPos->add(
				self::MINI_PLATFORM_MARGIN + $i % self::MINI_PLATFORMS_PER_SIDE * $spacing,
				1,
				self::MINI_PLATFORM_MARGIN + intdiv($i, self::MINI_PLATFORMS_PER_SIDE) * $spacing
			);
			$blocks = [];

			for ($x = 0; $x < self::MINI_PLATFORM_SIZE; $x++) {
				for ($z = 0; $z < self::MINI_PLATFORM_SIZE; $z++) {
					$blocks[] = $corner->add($x, 0, $z);
				}
			}
			$platforms[] = $blocks;
		}

		return $platforms;
	}

	/**
	 * @return non-empty-list<SpawnPoint>
	 */
	public function getSpawns() : array {
		return $this->spawns;
	}

	public function getWinnersCage() : Vector3 {
		return $this->winnersCage;
	}

	public function getLosersCage() : Vector3 {
		return $this->losersCage;
	}
}