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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\join;

use Closure;
use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena\Arena;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena\ArenaManager;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\lobby\WaitingLobbyNotFoundException;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\option\JoinPreferences;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\template\WorldTemplateException;
use Logger;
use pocketmine\player\Player;
use pocketmine\promise\Promise;
use pocketmine\promise\PromiseResolver;
use pocketmine\world\WorldException;
use Ramsey\Uuid\UuidInterface;
use function array_filter;
use function array_map;
use function array_values;
use function count;
use function implode;
use const PHP_INT_MAX;

/**
 * Finds places in the matches of this server: the match with the most preferred options, then the fullest, or a new one if
 * none will do. It also holds places for players on their way from another server.
 *
 * @template-covariant TArena of Arena = Arena
 */
final class LocalMatchmaker implements Matchmaker{

	public const DEFAULT_HOLD_SECONDS = 15;

	private bool $acceptingJoins = true;

	private int $maxArenas = PHP_INT_MAX;

	/** @var ?Closure(Arena, non-empty-list<UuidInterface>) : (int|float) */
	private ?Closure $ranking = null;

	/**
	 * @param ArenaManager<TArena> $arenaManager
	 * @param ArenaFactory<TArena> $arenaFactory
	 */
	public function __construct(
		private readonly ArenaManager $arenaManager,
		private readonly ArenaFactory $arenaFactory,
		private readonly Logger $logger
	){
	}

	/**
	 * Stops letting players into the matches of this server, for example before it is removed.
	 */
	public function setAcceptingJoins(bool $accepting) : self{
		$this->acceptingJoins = $accepting;
		$this->arenaManager->notifyAvailabilityChange();

		return $this;
	}

	/**
	 * Limits how many matches there can be at once. Those that are over don't count, so everyone can play again: until they
	 * close, there can be more worlds than this. With 0, this server has no matches, for example because it is a lobby.
	 */
	public function setMaxArenas(int $maxArenas) : self{
		if($maxArenas < 0){
			throw new InvalidArgumentException("Max arenas must be non-negative, got $maxArenas");
		}

		$this->maxArenas = $maxArenas;
		$this->arenaManager->notifyAvailabilityChange();

		return $this;
	}

	/**
	 * Changes which match goes first among those with the same preferred options: the one with the highest number. Without
	 * it, the fullest.
	 *
	 * @param Closure(Arena, non-empty-list<UuidInterface>) : (int|float) $ranking receives a match and the group looking for one
	 */
	public function setRanking(Closure $ranking) : self{
		$this->ranking = $ranking;

		return $this;
	}

	public function isAcceptingJoins() : bool{
		return $this->acceptingJoins;
	}

	/**
	 * Whether whoever asks for a match now could get a new one.
	 */
	public function canCreateArena() : bool{
		return $this->acceptingJoins && $this->arenaFactory->canCreateArena() && !$this->isFull();
	}

	private function isFull() : bool{
		$openArenas = array_filter($this->arenaManager->getArenas(), static fn(Arena $arena) : bool => !$arena->getLifecycle()->isMatchOver());

		return count($openArenas) >= $this->maxArenas;
	}

	/**
	 * How many can enter a new match together.
	 */
	public function getMaxGroupSize() : int{
		return $this->arenaFactory->getMaxGroupSize();
	}

	public function findDestination(JoinRequest $request) : Promise{
		/** @var PromiseResolver<JoinDestination|JoinRefusal> $resolver */
		$resolver = new PromiseResolver();
		$resolver->resolve($this->selectDestination($request));

		return $resolver->getPromise();
	}

	public function cancelSearch(JoinRequest $request) : void{
		// The answer is always immediate.
	}

	/**
	 * Holds places for players who are on their way from another server. They take them when they arrive: see {@see JoinListener}.
	 * Each player holds one place at a time: holding another frees the one they had.
	 *
	 * @return Arena|JoinRefusal where the places are, or why this server can't take them
	 */
	public function holdPlaces(HoldRequest $request) : Arena|JoinRefusal{
		$arena = $request->requestId === null ? null : $this->getArenaByRequest($request->requestId);
		if($arena !== null){
			return $arena; // the answer to the first one was lost
		}
		if(!$this->acceptingJoins){
			return StandardRefusal::NOT_ACCEPTING_JOINS;
		}

		$playerIds = $request->playerIds;
		$arena = null;
		if($request->arenaId !== null){
			$arena = $this->arenaManager->getArena($request->arenaId);
			if($arena === null || !self::canEnter($arena, $playerIds)){
				return $arena?->isJoinable() === true ? StandardRefusal::ARENA_FULL : StandardRefusal::ARENA_NOT_JOINABLE;
			}
		}elseif(!$request->private){
			$arena = $this->findArena($request->preferences, $playerIds);
		}

		if($arena === null){
			$arena = $this->createArena(new ArenaRequest($request->preferences, count($playerIds), $request->private, data: $request->data));
			if($arena instanceof JoinRefusal){
				return $arena;
			}
			$this->closeIfNobodyArrives($arena);
		}

		foreach($this->arenaManager->getArenas() as $otherArena){
			if($otherArena !== $arena){
				$otherArena->getPlayers()->getHeldPlaces()->releasePlaces($playerIds);
			}
		}
		$newcomers = array_values(array_filter($playerIds, static fn(UuidInterface $playerId) : bool => !self::isInside($arena, $playerId)));
		if(count($newcomers) !== 0){
			$arena->getPlayers()->getHeldPlaces()->holdPlaces($newcomers, $request->seconds, $request->preferences, $request->requestId, $request->data);
		}

		return $arena;
	}

	/**
	 * Frees the places of a group that is no longer coming.
	 */
	public function releasePlaces(UuidInterface $requestId) : void{
		foreach($this->arenaManager->getArenas() as $arena){
			$arena->getPlayers()->getHeldPlaces()->releaseRequest($requestId);
		}
	}

	private function getArenaByRequest(UuidInterface $requestId) : ?Arena{
		foreach($this->arenaManager->getArenas() as $arena){
			if($arena->getPlayers()->getHeldPlaces()->hasRequest($requestId)){
				return $arena;
			}
		}

		return null;
	}

	private function selectDestination(JoinRequest $request) : JoinDestination|JoinRefusal{
		if(!$this->acceptingJoins){
			return StandardRefusal::NOT_ACCEPTING_JOINS;
		}
		if($request->code !== null){
			$arena = $this->arenaManager->getArenaByCode($request->code);

			return $arena === null ? StandardRefusal::CODE_NOT_FOUND : new ArenaDestination($this->arenaManager, $arena);
		}

		if(!$request->private){
			$playerIds = array_map(static fn(Player $player) : UuidInterface => $player->getUniqueId(), $request->players);
			$arena = $this->findArena($request->preferences, $playerIds);
			if($arena !== null){
				return new ArenaDestination($this->arenaManager, $arena);
			}
		}

		$arena = $this->createArena(new ArenaRequest($request->preferences, count($request->players), $request->private, $request->initiator));

		return $arena instanceof JoinRefusal ? $arena : new NewArenaDestination($this->arenaManager, $arena, $this->logger);
	}

	/**
	 * @param non-empty-list<UuidInterface> $playerIds a group
	 */
	private function findArena(JoinPreferences $preferences, array $playerIds) : ?Arena{
		$best = null;
		$bestRank = null;

		foreach($this->arenaManager->getArenas() as $arena){
			$properties = $arena->getJoinProperties();
			if(!$preferences->isMetBy($properties)){
				continue;
			}
			if(self::areReturning($arena, $playerIds)){
				return $arena;
			}
			if($arena->isPrivate() || !self::canEnter($arena, $playerIds)){
				continue;
			}

			$insideCount = self::countInside($arena, $playerIds);
			$rank = [
				$preferences->countPreferredMet($properties),
				$this->ranking === null ? count($arena->getPlayers()->getActivePlayers()) - $insideCount : ($this->ranking)($arena, $playerIds),
				$insideCount + self::countHeld($arena, $playerIds) // if two are as good, they stay where they are
			];
			if($bestRank === null || $rank > $bestRank){
				$best = $arena;
				$bestRank = $rank;
			}
		}

		return $best;
	}

	/**
	 * @param list<UuidInterface> $playerIds
	 */
	private static function canEnter(Arena $arena, array $playerIds) : bool{
		return ($arena->isJoinable() && self::hasRoomFor($arena, $playerIds)) || self::areReturning($arena, $playerIds);
	}

	/**
	 * Whether a whole group was playing there, and is expected back.
	 *
	 * @param list<UuidInterface> $playerIds
	 */
	private static function areReturning(Arena $arena, array $playerIds) : bool{
		return count(array_filter($playerIds, $arena->getPlayers()->getHeldPlaces()->isReturning(...))) === count($playerIds);
	}

	/**
	 * Whether a group fits. Those who are already inside or on their way have a place.
	 *
	 * @param list<UuidInterface> $playerIds
	 */
	private static function hasRoomFor(Arena $arena, array $playerIds) : bool{
		return $arena->getRemainingSlots() >= count($playerIds) - self::countInside($arena, $playerIds) - self::countHeld($arena, $playerIds);
	}

	/**
	 * @param list<UuidInterface> $playerIds
	 */
	private static function countInside(Arena $arena, array $playerIds) : int{
		return count(array_filter($playerIds, static fn(UuidInterface $playerId) : bool => self::isInside($arena, $playerId)));
	}

	/**
	 * @param list<UuidInterface> $playerIds
	 */
	private static function countHeld(Arena $arena, array $playerIds) : int{
		$heldPlaces = $arena->getPlayers()->getHeldPlaces();

		return count(array_filter($playerIds, $heldPlaces->isHeld(...)));
	}

	private static function isInside(Arena $arena, UuidInterface $playerId) : bool{
		foreach($arena->getPlayers()->getParticipants() as $player){
			if($player->getUniqueId()->equals($playerId)){
				return true;
			}
		}

		return false;
	}

	private function createArena(ArenaRequest $request) : Arena|JoinRefusal{
		if(!$this->arenaFactory->canCreateArena()){
			return StandardRefusal::NO_ARENA_AVAILABLE;
		}
		if($request->groupSize > $this->arenaFactory->getMaxGroupSize()){
			return StandardRefusal::PARTY_TOO_LARGE;
		}
		if($this->isFull()){
			return StandardRefusal::ARENA_FULL;
		}

		try{
			$arena = $this->arenaFactory->createArena($request);
			if($arena instanceof JoinRefusal){
				return $arena;
			}
			$registered = false;
			try{
				$this->arenaManager->registerArena($arena);
				$registered = true;
			}finally{
				if(!$registered){
					$arena->close();
				}
			}
		}catch(WaitingLobbyNotFoundException){
			return StandardRefusal::NO_WAITING_LOBBY;
		}catch(WorldTemplateException | WorldException $e){
			$this->logger->error("Failed to create arena: " . $e->getMessage());
			return StandardRefusal::ERROR;
		}

		if(!$arena->isJoinable()){
			$arena->close();
			$this->logger->error("Nobody can enter a new arena. Its first phase must return true in isJoinable()");
			return StandardRefusal::ERROR;
		}
		if($request->private && (!$arena->isPrivate() || $arena->getCode() === null)){
			$arena->close();
			$this->logger->error("A new private arena is not private or has no code. Check createArena() in " . $this->arenaFactory::class);
			return StandardRefusal::ERROR;
		}

		$missing = $request->preferences->getMissingTypeIds($arena->getJoinProperties());
		if(count($missing) !== 0){
			$arena->close();
			$this->logger->error("A new arena does not have the options it was created for. Check its getJoinProperties(): " . implode(", ", $missing));
			return StandardRefusal::ERROR;
		}
		if($arena->getRemainingSlots() < $request->groupSize){
			$arena->close();
			return StandardRefusal::PARTY_TOO_LARGE;
		}

		return $arena;
	}

	/**
	 * Closes a new arena if the places held in it expire before anyone enters.
	 */
	private function closeIfNobodyArrives(Arena $arena) : void{
		$joinHooks = $arena->getPlayers()->getJoinHooks();
		$heldPlaces = $arena->getPlayers()->getHeldPlaces();

		$onChange = static function() use ($arena, $heldPlaces) : void{
			if(count($heldPlaces) === 0){
				$arena->close();
			}
		};
		$onJoin = static function() use ($joinHooks, $heldPlaces, $onChange, &$onJoin) : void{
			$joinHooks->remove($onJoin);
			$heldPlaces->getChangeHooks()->remove($onChange);
		};
		$heldPlaces->getChangeHooks()->add($onChange);
		$joinHooks->add($onJoin);
	}
}