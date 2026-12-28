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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\lobby;

use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\world\SpawnPoint;
use pocketmine\math\Vector3;
use function count;
use function is_array;
use function is_int;
use function is_string;

/**
 * The details of a {@see WaitingLobby}: where players appear, the time of day, and where its leaderboard and best players go.
 */
final readonly class WaitingLobbyData{

	private const DEFAULT_TIME_TICKS = 6000; // noon

	private const KEY_NAME = "name";
	private const KEY_SPAWNS = "spawns";
	private const KEY_TIME_TICKS = "timeTicks";
	private const KEY_LEADERBOARD = "leaderboard";
	private const KEY_TOP_STANDS = "topStands";
	private const KEY_RANK = "rank";

	/**
	 * @param non-empty-string           $name
	 * @param non-empty-list<SpawnPoint> $spawns
	 * @param array<int, SpawnPoint>     $topStands rank (starting at 1) => stand spawn point
	 */
	public function __construct(
		public string $name,
		public int $timeTicks,
		public array $spawns,
		public ?Vector3 $leaderboardPosition = null,
		public array $topStands = []
	){
		if($name === ""){
			throw new InvalidArgumentException("Waiting lobby name must not be empty");
		}
		if(count($spawns) === 0){
			throw new InvalidArgumentException("Waiting lobby requires at least one spawn point");
		}
	}

	/**
	 * @param array<mixed> $data
	 */
	public static function fromArray(array $data) : self{
		$name = $data[self::KEY_NAME] ?? null;
		if(!is_string($name) || $name === ""){
			throw new InvalidArgumentException("Waiting lobby 'name' must be a non-empty string");
		}

		$rawSpawns = $data[self::KEY_SPAWNS] ?? null;
		if(!is_array($rawSpawns) || count($rawSpawns) === 0){
			throw new InvalidArgumentException("Waiting lobby 'spawns' must be a non-empty list");
		}
		$spawns = [];

		foreach($rawSpawns as $entry){
			if(!is_array($entry)){
				throw new InvalidArgumentException("Each waiting lobby spawn entry must be an object");
			}
			$spawns[] = SpawnPoint::fromArray($entry);
		}

		$leaderboard = $data[self::KEY_LEADERBOARD] ?? null;
		if($leaderboard !== null && !is_array($leaderboard)){
			throw new InvalidArgumentException("Waiting lobby 'leaderboard' must be an object");
		}

		$rawStands = $data[self::KEY_TOP_STANDS] ?? [];
		if(!is_array($rawStands)){
			throw new InvalidArgumentException("Waiting lobby top stands must be a list");
		}

		$topStands = [];

		foreach($rawStands as $stand){
			if(!is_array($stand)){
				throw new InvalidArgumentException("Each waiting lobby top stand entry must be an object");
			}
			$rank = $stand[self::KEY_RANK] ?? null;
			if(!is_int($rank) || $rank < 1){
				throw new InvalidArgumentException("Each waiting lobby top stand requires an integer rank >= 1");
			}
			$topStands[$rank] = SpawnPoint::fromArray($stand);
		}

		$timeTicks = $data[self::KEY_TIME_TICKS] ?? self::DEFAULT_TIME_TICKS;
		if(!is_int($timeTicks)){
			throw new InvalidArgumentException("Waiting lobby 'timeTicks' must be a whole number");
		}

		return new self(
			$name,
			$timeTicks,
			$spawns,
			$leaderboard === null ? null : SpawnPoint::fromArray($leaderboard)->toVector3(),
			$topStands
		);
	}
}