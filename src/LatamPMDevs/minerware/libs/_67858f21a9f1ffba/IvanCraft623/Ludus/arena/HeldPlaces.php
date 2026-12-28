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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena;

use Closure;
use Countable;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena\phase\ArenaPhase;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\option\JoinPreferences;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\utils\ObjectSet;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;
use function count;
use function max;

/**
 * Places of an arena kept for players who are on their way from another server, or who can come back. They count as taken
 * for everyone else.
 */
final class HeldPlaces implements Countable{

	/** @var array<string, HeldPlace> player UUID bytes => place */
	private array $places = [];
	/** @var array<string, HeldPlace> player UUID bytes => the place of those who are inside */
	private array $takenPlaces = [];

	/** @var ObjectSet<Closure() : void> */
	private readonly ObjectSet $changeHooks;

	public function __construct(){
		$this->changeHooks = new ObjectSet();
	}

	/**
	 * Called when places are held, released or expire. When a place is taken, {@see ArenaPlayers::getJoinHooks()} are called instead.
	 *
	 * @return ObjectSet<Closure() : void>
	 */
	public function getChangeHooks() : ObjectSet{
		return $this->changeHooks;
	}

	/**
	 * @param non-empty-list<UuidInterface> $playerIds   a group, which stays together
	 * @param JoinPreferences               $preferences what they asked for, to play again
	 * @param ?UuidInterface                $requestId   to free them later with {@see self::releaseRequest()}
	 * @param array<string>                 $data        whatever the game has to know about the group
	 */
	public function holdPlaces(
		array $playerIds,
		int $seconds,
		JoinPreferences $preferences = new JoinPreferences(),
		?UuidInterface $requestId = null,
		array $data = []
	) : void{
		foreach($playerIds as $playerId){
			if($this->isReturning($playerId)){
				$place = $this->places[$playerId->getBytes()];
				$place->remainingTicks = max($place->remainingTicks, $seconds * Server::TARGET_TICKS_PER_SECOND);
				continue;
			}
			$this->places[$playerId->getBytes()] = new HeldPlace($playerIds, $preferences, $seconds * Server::TARGET_TICKS_PER_SECOND, $requestId, $data);
		}

		$this->notifyChange();
	}

	/**
	 * Keeps the place of a player who has disconnected, so they can come back even if the match lets nobody else in. Call it
	 * while they leave, for example in {@see ArenaPhase::onPlayerLeave()}. A `JoinListener` takes them back.
	 */
	public function holdForReturn(Player $player, int $seconds) : void{
		$playerId = $player->getUniqueId();
		$place = $this->getPlace($playerId);

		$this->places[$playerId->getBytes()] = new HeldPlace(
			$place->group ?? [$playerId],
			$place->preferences ?? new JoinPreferences(),
			$seconds * Server::TARGET_TICKS_PER_SECOND,
			data: $place->data ?? [],
			isReturn: true
		);
		$this->notifyChange();
	}

	/**
	 * Whether a player was here before, and their place is kept for them to come back.
	 */
	public function isReturning(UuidInterface $playerId) : bool{
		return ($this->places[$playerId->getBytes()] ?? null)?->isReturn === true;
	}

	/**
	 * @return list<UuidInterface> those for whom {@see self::isReturning()}
	 */
	public function getReturningPlayerIds() : array{
		$playerIds = [];

		foreach($this->places as $playerId => $place){
			if($place->isReturn){
				$playerIds[] = Uuid::fromBytes((string) $playerId);
			}
		}

		return $playerIds;
	}

	/**
	 * Whether a place is kept for a player who has not entered yet.
	 */
	public function isHeld(UuidInterface $playerId) : bool{
		return isset($this->places[$playerId->getBytes()]);
	}

	/**
	 * Returns the place kept for a player, or the one with which they entered the arena, while they are inside.
	 */
	public function getPlace(UuidInterface $playerId) : ?HeldPlace{
		return $this->places[$playerId->getBytes()] ?? $this->takenPlaces[$playerId->getBytes()] ?? null;
	}

	/**
	 * Whether a request has places here, even if its players are already inside.
	 */
	public function hasRequest(UuidInterface $requestId) : bool{
		foreach([...$this->places, ...$this->takenPlaces] as $place){
			if($place->requestId !== null && $place->requestId->equals($requestId)){
				return true;
			}
		}

		return false;
	}

	/**
	 * The player of a place is inside, so it no longer counts.
	 *
	 * @internal used by {@see ArenaPlayers}
	 */
	public function takePlace(UuidInterface $playerId) : void{
		$key = $playerId->getBytes();
		if(isset($this->places[$key])){
			$this->takenPlaces[$key] = $this->places[$key];
			unset($this->places[$key]);
		}
	}

	/**
	 * Remembers with whom and for what someone entered, in case they disconnect and come back.
	 *
	 * @internal used by `JoinService`
	 *
	 * @param non-empty-list<UuidInterface> $group
	 */
	public function setTakenPlace(Player $player, array $group, JoinPreferences $preferences) : void{
		$key = $player->getUniqueId()->getBytes();
		$place = $this->takenPlaces[$key] ?? null;

		$this->takenPlaces[$key] = new HeldPlace($group, $preferences, 0, $place?->requestId, $place->data ?? []);
	}

	/**
	 * @internal used by {@see ArenaPlayers}
	 */
	public function forgetTakenPlace(UuidInterface $playerId) : void{
		unset($this->takenPlaces[$playerId->getBytes()]);
	}

	/**
	 * Frees the places of players who are no longer coming.
	 *
	 * @param list<UuidInterface> $playerIds
	 */
	public function releasePlaces(array $playerIds) : void{
		$heldCount = count($this);

		foreach($playerIds as $playerId){
			unset($this->places[$playerId->getBytes()]);
		}

		if(count($this) !== $heldCount){
			$this->notifyChange();
		}
	}

	/**
	 * Frees the places of a request. Those held again since then, for another request, are not touched.
	 */
	public function releaseRequest(UuidInterface $requestId) : void{
		$heldCount = count($this);

		foreach($this->places as $playerId => $place){
			if($place->requestId !== null && $place->requestId->equals($requestId)){
				unset($this->places[$playerId]);
			}
		}

		if(count($this) !== $heldCount){
			$this->notifyChange();
		}
	}

	/**
	 * @internal used by {@see ArenaManager::tick()}
	 */
	public function tick() : void{
		$expired = false;

		foreach($this->places as $playerId => $place){
			if(--$place->remainingTicks > 0){
				continue;
			}

			unset($this->places[$playerId]);
			$expired = true;
		}

		if($expired){
			$this->notifyChange();
		}
	}

	public function count() : int{
		return count($this->places);
	}

	private function notifyChange() : void{
		foreach($this->changeHooks as $hook){
			$hook();
		}
	}
}