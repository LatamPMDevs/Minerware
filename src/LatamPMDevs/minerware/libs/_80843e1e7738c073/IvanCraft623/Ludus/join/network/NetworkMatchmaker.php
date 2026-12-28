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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\network;

use Closure;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\arena\Arena;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\arena\ArenaCode;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\arena\ArenaManager;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\ArenaDestination;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\JoinDestination;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\JoinRefusal;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\JoinRequest;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\Matchmaker;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\network\message\MatchSearch;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\network\message\SearchCancellation;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\network\message\SearchResult;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\ServerDestination;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\StandardRefusal;
use LogicException;
use pocketmine\player\Player;
use pocketmine\promise\Promise;
use pocketmine\promise\PromiseResolver;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskScheduler;
use pocketmine\Server;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;
use WeakMap;
use function array_map;
use function hrtime;

/**
 * Asks a service for the matches of a game, wherever they are.
 */
final class NetworkMatchmaker implements Matchmaker{

	private const RESEND_PERIOD_SECONDS = 5;

	/** @var array<string, PendingSearch> search UUID bytes => search */
	private array $searches = [];

	private bool $enabled = false;

	/** @var WeakMap<JoinRequest, UuidInterface> also those that were answered, in case nobody can go there */
	private WeakMap $searchIds;

	/** @var Closure(ServerAddress) : JoinDestination */
	private Closure $destinationFactory;

	/** @var Closure() : float */
	private readonly Closure $clock;

	/**
	 * @param ArenaManager<covariant Arena> $arenaManager the matches of this server. In a lobby it is empty
	 * @param ?Closure() : float            $clock        current time in seconds, or null for the real time
	 */
	public function __construct(
		private readonly string $gameId,
		private readonly NetworkConnection $connection,
		private readonly ArenaManager $arenaManager,
		?Closure $clock = null
	){
		$this->clock = $clock ?? static fn() : float => hrtime(true) / 1e9;
		$this->searchIds = new WeakMap();
		$this->destinationFactory = static fn(ServerAddress $server) : JoinDestination => new ServerDestination($arenaManager, $server->address, $server->port);
		$connection->addHandler(SearchResult::class, $this->handleSearchResult(...));
	}

	/**
	 * Changes how players go to another server, for example through a proxy. Without it, they are transferred.
	 *
	 * @param Closure(ServerAddress) : JoinDestination $destinationFactory
	 */
	public function setDestinationFactory(Closure $destinationFactory) : self{
		$this->destinationFactory = $destinationFactory;

		return $this;
	}

	public function findDestination(JoinRequest $request) : Promise{
		/** @var PromiseResolver<JoinDestination|JoinRefusal> $resolver */
		$resolver = new PromiseResolver();
		$searchId = Uuid::uuid4();
		$message = new MatchSearch(
			$searchId,
			$this->gameId,
			array_map(static fn(Player $player) : UuidInterface => $player->getUniqueId(), $request->players),
			$request->preferences,
			$request->code === null ? null : ArenaCode::normalize($request->code),
			$request->private
		);

		$this->searchIds[$request] = $searchId;
		$this->searches[$searchId->getBytes()] = new PendingSearch($message, $resolver, ($this->clock)() + self::RESEND_PERIOD_SECONDS);
		$this->connection->send($message);

		return $resolver->getPromise();
	}

	public function cancelSearch(JoinRequest $request) : void{
		$searchId = $this->searchIds[$request] ?? null;
		if($searchId !== null){
			$this->forgetSearch($searchId);
		}
	}

	/**
	 * Calls {@see self::resendSearches()} every second. Call it once.
	 */
	public function enable(TaskScheduler $scheduler) : void{
		if($this->enabled){
			throw new LogicException("It is already enabled");
		}

		$this->enabled = true;
		$scheduler->scheduleRepeatingTask(new ClosureTask($this->resendSearches(...)), Server::TARGET_TICKS_PER_SECOND);
	}

	/**
	 * Asks again for the searches that have waited too long, in case the service has restarted.
	 */
	public function resendSearches() : void{
		$now = ($this->clock)();

		foreach($this->searches as $search){
			if($now >= $search->nextSendAt){
				$search->nextSendAt = $now + self::RESEND_PERIOD_SECONDS;
				$this->connection->send($search->message);
			}
		}
	}

	private function forgetSearch(UuidInterface $searchId) : void{
		unset($this->searches[$searchId->getBytes()]);
		$this->connection->send(new SearchCancellation($searchId));
	}

	private function handleSearchResult(SearchResult $result) : void{
		$key = $result->searchId->getBytes();
		$search = $this->searches[$key] ?? null;
		if($search === null){
			return; // cancelled, too late, or of another game
		}

		unset($this->searches[$key]);
		$search->resolver->resolve($this->createDestination($result));
	}

	private function createDestination(SearchResult $result) : JoinDestination|JoinRefusal{
		if($result->server === null || $result->arenaId === null){
			return $result->refusal ?? StandardRefusal::ERROR;
		}

		$arena = $this->arenaManager->getArena($result->arenaId);

		return $arena !== null
			? new ArenaDestination($this->arenaManager, $arena) // it is on this server, so nobody has to connect again
			: ($this->destinationFactory)($result->server);
	}
}