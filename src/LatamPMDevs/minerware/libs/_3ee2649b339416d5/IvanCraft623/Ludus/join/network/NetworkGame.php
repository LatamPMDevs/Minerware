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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network;

use Closure;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\arena\Arena;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\arena\ArenaCode;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\arena\ArenaManager;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\HoldRequest;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\JoinRefusal;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\LocalMatchmaker;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message\GameAnnouncement;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message\MatchSearch;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message\PlaceRelease;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message\PlaceRequest;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message\PlaceResponse;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message\SearchCancellation;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message\SearchResult;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message\ServerStatus;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\StandardRefusal;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\option\JoinOptionList;
use LogicException;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskScheduler;
use pocketmine\Server;
use function array_map;
use function count;
use function hrtime;
use function min;

/**
 * Lets the players of other servers into the matches of this one: it says what the game has and how its matches are doing, and
 * holds the places it is asked for.
 */
final class NetworkGame{

	private const ANNOUNCEMENT_PERIOD_SECONDS = 10;

	private float $nextAnnouncementAt = 0.0;

	private bool $enabled = false;

	/** @var Closure() : float */
	private readonly Closure $clock;

	/**
	 * @param string                        $gameId       the same on every server of the game
	 * @param ServerAddress                 $server       where players connect to enter this server
	 * @param ArenaManager<covariant Arena> $arenaManager
	 * @param Closure() : JoinOptionList    $getOptions   what players can ask for. It is called each time, so it can change
	 * @param int                           $holdSeconds  how long players have to arrive. More if they download a resource pack first
	 * @param ?Closure() : float            $clock        current time in seconds, or null for the real time
	 */
	public function __construct(
		private readonly string $gameId,
		private readonly ServerAddress $server,
		private readonly NetworkConnection $connection,
		private readonly ArenaManager $arenaManager,
		private readonly LocalMatchmaker $matchmaker,
		private readonly Closure $getOptions,
		private readonly int $holdSeconds = LocalMatchmaker::DEFAULT_HOLD_SECONDS,
		?Closure $clock = null
	){
		$this->clock = $clock ?? static fn() : float => hrtime(true) / 1e9;
		$connection
			->addHandler(PlaceRequest::class, $this->handlePlaceRequest(...))
			->addHandler(PlaceRelease::class, fn(PlaceRelease $release) => $this->matchmaker->releasePlaces($release->requestId))
			->addHandler(MatchSearch::class, $this->handleMatchSearch(...))
			->addHandler(SearchCancellation::class, fn(SearchCancellation $cancellation) => $this->matchmaker->releasePlaces($cancellation->searchId));
	}

	/**
	 * Calls {@see self::sendStatus()} every second. Call it once.
	 */
	public function enable(TaskScheduler $scheduler) : void{
		if($this->enabled){
			throw new LogicException("It is already enabled");
		}

		$this->enabled = true;
		$scheduler->scheduleRepeatingTask(new ClosureTask($this->sendStatus(...)), Server::TARGET_TICKS_PER_SECOND);
	}

	/**
	 * Tells the others how this server is, and from time to time what its game has. The status is sent even if nothing
	 * changed, so the others know that this server is up, and a service that restarts soon knows everything again.
	 */
	public function sendStatus() : void{
		$now = ($this->clock)();
		if($now >= $this->nextAnnouncementAt){
			$this->nextAnnouncementAt = $now + self::ANNOUNCEMENT_PERIOD_SECONDS;
			$this->connection->send(new GameAnnouncement(
				$this->gameId,
				$this->server,
				($this->getOptions)()->getAll(),
				min($this->matchmaker->getMaxGroupSize(), GameAnnouncement::NO_LIMIT)
			));
		}

		$this->connection->send($this->createStatus());
	}

	private function createStatus() : ServerStatus{
		return new ServerStatus(
			$this->gameId,
			$this->server,
			$this->matchmaker->canCreateArena(),
			array_map($this->createArenaStatus(...), $this->arenaManager->getArenas())
		);
	}

	private function createArenaStatus(Arena $arena) : ArenaStatus{
		$code = $arena->getCode();

		return new ArenaStatus(
			$arena->getUniqueId(),
			count($arena->getPlayers()->getActivePlayers()),
			min($arena->getRemainingSlots(), GameAnnouncement::NO_LIMIT),
			$this->matchmaker->isAcceptingJoins() && $arena->isJoinable(),
			$arena->getJoinProperties(),
			$code === null ? null : ArenaCode::normalize($code),
			$arena->isPrivate(),
			$arena->getPlayers()->getHeldPlaces()->getReturningPlayerIds()
		);
	}

	private function handlePlaceRequest(PlaceRequest $request) : void{
		if($request->gameId !== $this->gameId){
			return;
		}

		$arena = $this->holdPlaces($request);
		$this->connection->send($arena instanceof JoinRefusal
			? PlaceResponse::refused($request->requestId, $arena)
			: PlaceResponse::held($request->requestId, $arena->getUniqueId()));
	}

	/**
	 * A service answers these on its own. They only arrive here when a lobby is connected straight to the game.
	 */
	private function handleMatchSearch(MatchSearch $search) : void{
		if($search->gameId !== $this->gameId){
			return;
		}

		$arenaId = null;
		if($search->code !== null){
			$arenaId = $this->arenaManager->getArenaByCode($search->code)?->getUniqueId();
			if($arenaId === null){
				$this->connection->send(SearchResult::refused($search->searchId, StandardRefusal::CODE_NOT_FOUND));
				return;
			}
		}

		$request = new PlaceRequest($search->searchId, $search->gameId, $search->playerIds, $search->preferences, $arenaId, $search->private);
		$arena = $this->holdPlaces($request);
		$this->connection->send($arena instanceof JoinRefusal
			? SearchResult::refused($search->searchId, $arena)
			: SearchResult::found($search->searchId, $this->server, $arena->getUniqueId()));
	}

	private function holdPlaces(PlaceRequest $request) : Arena|JoinRefusal{
		$preferences = ($this->getOptions)()->resolvePreferences($request->preferences);

		return $preferences === null
			? StandardRefusal::UNKNOWN_OPTION
			: $this->matchmaker->holdPlaces(new HoldRequest(
				$request->playerIds,
				$preferences,
				$request->arenaId,
				$request->private,
				$this->holdSeconds,
				$request->requestId,
				$request->data
			));
	}
}