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
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena\ArenaCode;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena\ArenaManager;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\lobby\ServerLobby;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\option\JoinPreferences;
use Logger;
use pocketmine\player\Player;
use Ramsey\Uuid\UuidInterface;
use WeakMap;
use function array_filter;
use function array_map;
use function array_search;
use function array_udiff;
use function array_uintersect;
use function array_values;
use function count;
use function hrtime;
use function max;

/**
 * The way into a match for everyone: signs, NPCs, commands, and whoever wants to play again. It checks the group, asks the
 * {@see Matchmaker} where they go, and takes them there. They can be in another match: they leave it once there is a
 * place for them.
 */
final class JoinService{

	/** @var WeakMap<Player, float> player => when they last tried to join, in seconds of the clock */
	private WeakMap $lastAttempts;

	private OngoingSearches $searches;

	/** @var WeakMap<Player, JoinPreferences> player => what they asked for the last time they joined */
	private WeakMap $lastPreferences;

	/** @var WeakMap<Player, true> those who connected only to play, so they can't stay outside a match */
	private WeakMap $arrivals;

	private bool $handlesArrivals = false;

	/** @var Closure() : float */
	private readonly Closure $clock;

	/**
	 * @param ArenaManager<covariant Arena> $arenaManager
	 * @param ServerLobby                   $serverLobby  for those who left their match and could not enter the new one
	 * @param ?Closure() : float            $clock        current time in seconds, or null for the real time
	 */
	public function __construct(
		private readonly ArenaManager $arenaManager,
		private readonly Matchmaker $matchmaker,
		private readonly ServerLobby $serverLobby,
		private readonly JoinSettings $settings,
		private readonly Logger $logger,
		?Closure $clock = null
	){
		$this->lastAttempts = new WeakMap();
		$this->searches = new OngoingSearches();
		$this->lastPreferences = new WeakMap();
		$this->arrivals = new WeakMap();
		$this->clock = $clock ?? static fn() : float => hrtime(true) / 1e9;
	}

	/**
	 * Shares who is waiting for a match with the other services of this server: see {@see OngoingSearches}.
	 */
	public function setSearches(OngoingSearches $searches) : self{
		$this->searches = $searches;

		return $this;
	}

	/**
	 * Sets whether something calls {@see self::handleArrival()} for whoever connects to this server.
	 *
	 * @internal used by {@see JoinListener}
	 */
	public function setHandlesArrivals(bool $handlesArrivals) : self{
		$this->handlesArrivals = $handlesArrivals;

		return $this;
	}

	/**
	 * Takes a player and their party to a match.
	 *
	 * @param ?string $code           to enter the private match that has it
	 * @param ?int    $timeoutSeconds how long they wait for a match, or null for what {@see JoinSettings} says
	 */
	public function join(
		Player $player,
		JoinPreferences $preferences = new JoinPreferences(),
		?string $code = null,
		?int $timeoutSeconds = null
	) : JoinResult|JoinRefusal{
		if($timeoutSeconds !== null && $timeoutSeconds < 1){
			throw new InvalidArgumentException("Timeout seconds must be at least 1, got $timeoutSeconds");
		}
		if(!$this->startCooldown($player)){
			return $this->notifyResult($player, StandardRefusal::COOLDOWN);
		}

		return $this->searchWithParty($player, $preferences, $code, timeoutSeconds: $timeoutSeconds);
	}

	/**
	 * Same as {@see self::join()}, with what someone wrote in a sign, an NPC or a command.
	 */
	public function joinWithFilter(Player $player, ?string $filter) : JoinResult|JoinRefusal{
		if(!$this->startCooldown($player)){
			return $this->notifyResult($player, StandardRefusal::COOLDOWN);
		}

		$preferences = $this->settings->parseFilter($filter);
		if($preferences instanceof JoinRefusal){
			return $this->notifyResult($player, $preferences);
		}

		return $this->searchWithParty($player, $preferences);
	}

	/**
	 * Takes these players to the same match, for example a group of {@see ArenaPlayers::getGroups()} when their match ends.
	 * There is no cooldown, since it is not up to them.
	 *
	 * @param non-empty-list<Player> $players the first one is told the result
	 */
	public function joinGroup(array $players, JoinPreferences $preferences = new JoinPreferences()) : JoinResult|JoinRefusal{
		return $this->search(new JoinRequest($players[0], $players, $preferences));
	}

	/**
	 * Creates a private match and takes a player and their party to it.
	 */
	public function joinNewPrivateArena(Player $player, JoinPreferences $preferences = new JoinPreferences()) : JoinResult|JoinRefusal{
		if(!$this->startCooldown($player)){
			return $this->notifyResult($player, StandardRefusal::COOLDOWN);
		}

		return $this->searchWithParty($player, $preferences, private: true);
	}

	/**
	 * Lets in someone who has just connected, if there is a place held for them. If their match no longer accepts them, they
	 * are told and sent to the lobby. It does nothing if they are already in a match.
	 *
	 * @internal used by {@see JoinListener}
	 *
	 * @param bool $findMatch whether to look for a match if there is none, or send them back to the lobby if they can't play
	 */
	public function handleArrival(Player $player, bool $findMatch = false) : void{
		if($this->isInArena($player)){
			return; // another listener let them in
		}

		$playerId = $player->getUniqueId();
		$preferences = new JoinPreferences();
		$refusal = null;

		foreach($this->arenaManager->getArenas() as $arena){
			$place = $arena->getPlayers()->getHeldPlaces()->getPlace($playerId);
			if($place === null){
				continue;
			}

			$preferences = $place->preferences;
			$this->regroup($arena, $player, $place->group);
			$result = $this->send([$player], new ArenaDestination($this->arenaManager, $arena));
			if($result === JoinResult::JOINED){
				$this->lastPreferences[$player] = $preferences;
				$this->notifyResult($player, JoinResult::JOINED);
				return;
			}
			$arena->getPlayers()->getHeldPlaces()->releasePlaces([$playerId]);
			$refusal = $result;
		}

		if($findMatch){
			$this->arrivals[$player] = true;
			$this->search(new JoinRequest($player, preferences: $preferences)); // their party arrives one by one
		}elseif($refusal !== null){
			$this->notifyResult($player, $refusal); // their match started without them
			$this->serverLobby->send($player);
		}
	}

	/**
	 * Takes a player to watch a match, leaving the one they are in and what they were waiting for. There is no cooldown.
	 */
	public function spectate(Player $player, Arena $arena) : JoinResult|JoinRefusal{
		$permission = $this->settings->getSpectatePermission();
		if($permission !== null && !$player->hasPermission($permission)){
			return $this->notifyResult($player, StandardRefusal::NO_PERMISSION);
		}

		$result = $this->send([$player], new SpectatorDestination($this->arenaManager, $arena));
		if($result === JoinResult::SPECTATING){
			$this->leaveSearches([$player]);
			unset($this->arrivals[$player]);
		}

		return $this->notifyResult($player, $result);
	}

	/**
	 * Whether a matchmaker is still looking for a match for them.
	 */
	public function isSearching(Player $player) : bool{
		return $this->searches->getSearch($player) !== null;
	}

	/**
	 * Stops looking for a match for a player and their group. Returns false if they were not. Those who connected only
	 * to play go back to the lobby.
	 */
	public function cancelSearch(Player $player) : bool{
		$search = $this->searches->getSearch($player);
		if($search === null){
			return false;
		}

		$this->forgetSearch($search);
		$search->service->fail($search->request, StandardRefusal::SEARCH_CANCELLED);

		return true;
	}

	/**
	 * Whoever disconnects no longer searches, and neither does their group.
	 *
	 * @internal used by {@see JoinListener}
	 */
	public function handleQuit(Player $player) : void{
		$this->leaveSearches([$player]);
	}

	/**
	 * Ends the searches that have taken too long.
	 *
	 * @internal used by {@see JoinListener}
	 */
	public function expireSearches() : void{
		foreach($this->searches->getAll() as $search){
			if($search->service === $this && $search->expiresAt <= ($this->clock)()){
				$this->forgetSearch($search);
				$this->fail($search->request, StandardRefusal::SEARCH_TIMED_OUT);
			}
		}
	}

	/**
	 * Returns what a player asked for the last time they joined, to play again.
	 */
	public function getLastPreferences(Player $player) : JoinPreferences{
		return $this->lastPreferences[$player] ?? new JoinPreferences();
	}

	/**
	 * How long until they can try to join again, or 0 if they already can.
	 */
	public function getRemainingCooldownSeconds(Player $player) : float{
		$last = $this->lastAttempts[$player] ?? null;

		return $last === null ? 0.0 : max(0.0, $this->settings->getCooldownSeconds() - (($this->clock)() - $last));
	}

	/**
	 * Starts the cooldown of a player, returning false if the previous one has not ended.
	 */
	private function startCooldown(Player $player) : bool{
		if($this->getRemainingCooldownSeconds($player) > 0.0){
			return false;
		}

		$this->lastAttempts[$player] = ($this->clock)();

		return true;
	}

	private function searchWithParty(
		Player $player,
		JoinPreferences $preferences,
		?string $code = null,
		bool $private = false,
		?int $timeoutSeconds = null
	) : JoinResult|JoinRefusal{
		$resolver = $this->settings->getPartyResolver();
		$party = $resolver === null ? [$player] : $resolver($player);
		if($party === null){
			return $this->fail(new JoinRequest($player), StandardRefusal::NOT_PARTY_LEADER);
		}

		return $this->search(new JoinRequest($player, $party, $preferences, $code, $private), true, $timeoutSeconds);
	}

	/**
	 * @param bool $isParty        whether they are still a group only if their party says so
	 * @param ?int $timeoutSeconds null for the one of the settings
	 */
	private function search(JoinRequest $request, bool $isParty = false, ?int $timeoutSeconds = null) : JoinResult|JoinRefusal{
		$refusal = $this->validateMembers($request);
		if($refusal !== null){
			return $this->fail($request, $refusal);
		}
		if($request->code !== null && ArenaCode::normalize($request->code) === ""){
			return $this->fail($request, StandardRefusal::CODE_NOT_FOUND);
		}

		$prepared = $request;
		$preparer = $this->settings->getPreferencesPreparer();
		if($preparer !== null){
			$preferences = $preparer($request->players, $request->preferences);
			$prepared = new JoinRequest($request->initiator, $request->players, $preferences, $request->code, $request->private);
		}

		$this->leaveSearches($request->players);
		$deadline = ($this->clock)() + ($timeoutSeconds ?? $this->settings->getSearchTimeoutSeconds());
		$this->searches->addSearch(new OngoingSearch($this, $prepared, $deadline));

		/** @var JoinResult|JoinRefusal|null $result */
		$result = null;
		$this->matchmaker->findDestination($prepared)->onCompletion(
			function(JoinDestination|JoinRefusal $answer) use ($request, $prepared, $isParty, &$result) : void{
				$result = $this->completeSearch($request, $prepared, $answer, $isParty);
			},
			function() use ($request, $prepared, $isParty, &$result) : void{
				$result = $this->completeSearch($request, $prepared, StandardRefusal::ERROR, $isParty);
			}
		);

		return $result ?? $this->notifyResult($request->initiator, JoinResult::SEARCHING);
	}

	/**
	 * Takes a group where they are going. Those who leave their match for one that can't take them go to the lobby.
	 *
	 * @param non-empty-list<Player> $players
	 */
	private function send(array $players, JoinDestination $destination) : JoinResult|JoinRefusal{
		$leaving = array_filter($players, $this->isInArena(...));
		$result = $destination->send($players);

		if($result === JoinResult::TRANSFERRED && !$this->handlesArrivals){
			$this->handlesArrivals = true; // once is enough
			$this->logger->warning("Players were sent to another server, but this plugin has no JoinListener. " .
				"Register one on every server, or players won't enter their match when they arrive.");
		}

		if($result === JoinResult::TRANSFERRED || $result instanceof JoinRefusal){
			foreach($leaving as $player){
				$arena = $this->arenaManager->getArenaByPlayer($player);
				if($arena === null && $player->isOnline()){
					$this->serverLobby->send($player);
				}elseif($result === JoinResult::TRANSFERRED){
					$arena?->removePlayerWithoutTeleport($player); // a proxy takes a moment to move them
				}
			}
		}

		return $result;
	}

	/**
	 * @param JoinRequest $request  what they asked for
	 * @param JoinRequest $prepared what was searched
	 */
	private function completeSearch(
		JoinRequest $request,
		JoinRequest $prepared,
		JoinDestination|JoinRefusal $answer,
		bool $isParty
	) : JoinResult|JoinRefusal{
		$search = $this->searches->getSearch($request->initiator);
		if($search === null || $search->request !== $prepared){
			return StandardRefusal::SEARCH_CANCELLED;
		}

		$this->searches->removeSearch($search);
		// Something may have changed if the answer took a while.
		$online = array_values(array_filter($request->players, static fn(Player $player) : bool => $player->isOnline()));
		if(count($online) !== count($request->players)){
			$this->matchmaker->cancelSearch($prepared);
			return $this->failRest($request, $online);
		}

		$current = $isParty ? $this->removeOldMembers($request) : $request;
		if($current !== null && count($current->players) !== count($request->players)){
			$this->failRest($request, array_values(array_udiff($request->players, $current->players, self::comparePlayers(...))));
		}
		$refusal = $current === null ? StandardRefusal::NOT_PARTY_LEADER : $this->validateMembers($current);
		$current ??= $request;
		$result = $refusal ?? ($answer instanceof JoinDestination ? $this->send($current->players, $answer) : $answer);
		if($result instanceof JoinRefusal){
			if($answer instanceof JoinDestination){
				$this->matchmaker->cancelSearch($prepared); // nobody is going there
			}
			return $this->fail($current, $result);
		}

		$playerIds = array_map(static fn(Player $player) : UuidInterface => $player->getUniqueId(), $current->players);
		foreach($current->players as $player){
			$this->lastPreferences[$player] = $current->preferences;
			$this->arenaManager->getArenaByPlayer($player)?->getPlayers()->getHeldPlaces()->setTakenPlace($player, $playerIds, $current->preferences);
			unset($this->arrivals[$player]);
		}

		return $this->notifyResult($current->initiator, $result);
	}

	/**
	 * Tells those who are left of a group that it no longer searches.
	 *
	 * @param list<Player> $players
	 */
	private function failRest(JoinRequest $request, array $players) : JoinRefusal{
		if(count($players) === 0){
			return StandardRefusal::SEARCH_CANCELLED;
		}

		$key = array_search($request->initiator, $players, true);
		$initiator = $players[$key === false ? 0 : $key]; // the first one if the initiator left

		return $this->fail(new JoinRequest($initiator, $players), StandardRefusal::SEARCH_CANCELLED);
	}

	/**
	 * Returns the same request without those who have left the party, or null if the initiator no longer leads it.
	 */
	private function removeOldMembers(JoinRequest $request) : ?JoinRequest{
		$resolver = $this->settings->getPartyResolver();
		$party = $resolver === null ? $request->players : $resolver($request->initiator);
		if($party === null){
			return null;
		}

		$members = array_uintersect($request->players, $party, self::comparePlayers(...));

		return new JoinRequest($request->initiator, array_values($members), $request->preferences, $request->code, $request->private);
	}

	private static function comparePlayers(Player $a, Player $b) : int{
		return $a->getId() <=> $b->getId();
	}

	/**
	 * Ends what some players were waiting for, because they are going to wait for something else or they disconnect. If they
	 * were in a group, the rest are told that it no longer searches.
	 *
	 * @param non-empty-list<Player> $players
	 */
	private function leaveSearches(array $players) : void{
		foreach($players as $player){
			$search = $this->searches->getSearch($player);
			if($search === null){
				continue;
			}

			$this->forgetSearch($search);
			$search->service->failRest($search->request, array_values(array_udiff($search->request->players, $players, self::comparePlayers(...))));
		}
	}

	private function forgetSearch(OngoingSearch $search) : void{
		$this->searches->removeSearch($search);
		$search->service->matchmaker->cancelSearch($search->request);
	}

	/**
	 * Puts someone who is arriving with those of their group who are already inside, since each of them connects on their own.
	 *
	 * @param list<UuidInterface> $playerIds
	 */
	private function regroup(Arena $arena, Player $player, array $playerIds) : void{
		$isInGroup = [];
		foreach($playerIds as $playerId){
			$isInGroup[$playerId->getBytes()] = true;
		}

		$inside = array_values(array_filter(
			$arena->getPlayers()->getParticipants(),
			static fn(Player $other) : bool => isset($isInGroup[$other->getUniqueId()->getBytes()])
		));
		if(count($inside) !== 0){
			$arena->getPlayers()->addGroup([$player, ...$inside]);
		}
	}

	private function isInArena(Player $player) : bool{
		return $this->arenaManager->getArenaByPlayer($player) !== null;
	}

	/**
	 * Returns why these players cannot join any match, or null if they can.
	 */
	private function validateMembers(JoinRequest $request) : ?JoinRefusal{
		if(count($request->players) > $this->settings->getMaxPartySize()){
			return StandardRefusal::PARTY_TOO_LARGE;
		}

		$permission = $this->settings->getPermission();
		foreach($request->players as $player){
			$isInitiator = $player === $request->initiator;

			if($permission !== null && !$player->hasPermission($permission)){
				return $isInitiator ? StandardRefusal::NO_PERMISSION : StandardRefusal::PARTY_MEMBER_NO_PERMISSION;
			}

		}

		return null;
	}

	private function fail(JoinRequest $request, JoinRefusal $refusal) : JoinRefusal{
		$this->notifyResult($request->initiator, $refusal);

		foreach($request->players as $player){
			if(isset($this->arrivals[$player])){
				unset($this->arrivals[$player]);
				if($player->isOnline() && !$this->isInArena($player)){
					$this->serverLobby->send($player);
				}
			}
		}

		return $refusal;
	}

	private function notifyResult(Player $player, JoinResult|JoinRefusal $result) : JoinResult|JoinRefusal{
		($this->settings->getResultHandler())($player, $result, $this->getRemainingCooldownSeconds($player));

		return $result;
	}
}