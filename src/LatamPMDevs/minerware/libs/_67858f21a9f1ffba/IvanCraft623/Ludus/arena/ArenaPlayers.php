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

use ArrayIterator;
use Closure;
use Countable;
use IteratorAggregate;
use pocketmine\lang\Translatable;
use pocketmine\player\Player;
use pocketmine\utils\ObjectSet;
use pocketmine\world\sound\Sound;
use Traversable;
use function count;

/**
 * Everyone inside an arena. Here a "player" is anyone in it: those who are playing are the active players, and those who
 * only watch are the spectators, hidden from the active ones automatically. Iterating or counting it includes both.
 *
 * It is the only record of who is in an arena: {@see ArenaManager} follows its hooks, so nothing else has to be told when
 * someone joins or leaves.
 *
 * @implements IteratorAggregate<int, Player>
 */
final class ArenaPlayers implements Countable, IteratorAggregate{

	/** @var array<int, Player> entity ID => active player */
	private array $activePlayers = [];

	/** @var array<int, Player> entity ID => spectator */
	private array $spectators = [];

	/** @var array<int, true> entity IDs of the active players who are respawning */
	private array $respawning = [];

	/** @var array<int, int> player entity ID => party group ID */
	private array $groupIdsByPlayerId = [];

	private int $nextGroupId = 1;

	/** @var array<int, Player> entity ID => who came to play, even if they are a spectator now */
	private array $participants = [];

	/** @var array<int, LeavingPlayer> entity ID => who is out, but not reset yet */
	private array $leavingPlayers = [];

	private readonly HeldPlaces $heldPlaces;

	/** @var ObjectSet<Closure(Player, bool) : void> */
	private readonly ObjectSet $joinHooks;

	/** @var ObjectSet<Closure(Player, bool) : void> */
	private readonly ObjectSet $leaveHooks;

	/** @var ObjectSet<Closure(Player, bool) : void> */
	private readonly ObjectSet $postLeaveHooks;

	/** @var ObjectSet<Closure(Player, bool) : void> */
	private readonly ObjectSet $spectatorChangeHooks;

	public function __construct(){
		$this->heldPlaces = new HeldPlaces();
		$this->joinHooks = new ObjectSet();
		$this->leaveHooks = new ObjectSet();
		$this->postLeaveHooks = new ObjectSet();
		$this->spectatorChangeHooks = new ObjectSet();
	}

	/**
	 * Called after someone joins. The second argument is whether they are a spectator.
	 *
	 * @return ObjectSet<Closure(Player, bool) : void>
	 */
	public function getJoinHooks() : ObjectSet{
		return $this->joinHooks;
	}

	/**
	 * Called as soon as someone leaves, before they are reset. The second argument is whether they were a spectator.
	 *
	 * @return ObjectSet<Closure(Player, bool) : void>
	 */
	public function getLeaveHooks() : ObjectSet{
		return $this->leaveHooks;
	}

	/**
	 * Called once whoever left is already as they should be outside, so they can enter another arena. The second argument is
	 * whether they were a spectator.
	 *
	 * @return ObjectSet<Closure(Player, bool) : void>
	 */
	public function getPostLeaveHooks() : ObjectSet{
		return $this->postLeaveHooks;
	}

	/**
	 * Called after an active player becomes a spectator, or the other way around, without leaving.
	 * The second argument is whether they are a spectator now.
	 *
	 * @return ObjectSet<Closure(Player, bool) : void>
	 */
	public function getSpectatorChangeHooks() : ObjectSet{
		return $this->spectatorChangeHooks;
	}

	/**
	 * Adds an active player. Only for whoever implements an {@see Arena}: to let a spectator play, use
	 * {@see self::moveToActivePlayers()}.
	 */
	public function addActivePlayer(Player $player) : void{
		$id = $player->getId();
		if(isset($this->activePlayers[$id])){
			return;
		}

		$wasSpectator = isset($this->spectators[$id]);

		unset($this->spectators[$id]);
		$this->activePlayers[$id] = $player;
		$this->participants[$id] = $player;
		$this->heldPlaces->takePlace($player->getUniqueId());
		$this->updateVisibility($player);

		$this->notify($wasSpectator ? $this->spectatorChangeHooks : $this->joinHooks, $player, false);
	}

	/**
	 * Adds a spectator. Only for whoever implements an {@see Arena}: to eliminate a player, use {@see self::moveToSpectators()}.
	 */
	public function addSpectator(Player $player) : void{
		$id = $player->getId();
		if(isset($this->spectators[$id])){
			return;
		}

		$wasPlayer = isset($this->activePlayers[$id]);
		if($wasPlayer){
			$player->removeCurrentWindow(); // while they can still move items, or they lose what is on the cursor
		}

		unset($this->activePlayers[$id], $this->respawning[$id]);
		$this->spectators[$id] = $player;
		$this->updateVisibility($player);

		$this->notify($wasPlayer ? $this->spectatorChangeHooks : $this->joinHooks, $player, true);
	}

	/**
	 * Records that $players come together, so team games can keep them together: see {@see self::getGroups()}. Call it
	 * before they enter, so the game already knows it when it is told about each of them.
	 *
	 * @param non-empty-list<Player> $players
	 */
	public function addGroup(array $players) : void{
		$groupId = $this->nextGroupId++;

		foreach($players as $player){
			$this->groupIdsByPlayerId[$player->getId()] = $groupId;
		}
	}

	/**
	 * Takes some players out of their group, for example because they could not enter.
	 *
	 * @param array<Player> $players
	 */
	public function removeFromGroup(array $players) : void{
		foreach($players as $player){
			unset($this->groupIdsByPlayerId[$player->getId()]);
		}
	}

	/**
	 * Returns who came to play grouped by party (solo players appear as 1-element groups). Those who became spectators
	 * during the match are still in their group.
	 *
	 * @return list<non-empty-list<Player>>
	 */
	public function getGroups() : array{
		/** @var array<int, non-empty-list<Player>> $grouped */
		$grouped = [];
		/** @var list<non-empty-list<Player>> $solos */
		$solos = [];

		foreach($this->participants as $id => $player){
			$groupId = $this->groupIdsByPlayerId[$id] ?? null;
			if($groupId === null){
				$solos[] = [$player];
			}else{
				$grouped[$groupId][] = $player;
			}
		}

		return [...$grouped, ...$solos];
	}

	/**
	 * Returns the places kept for players who are on their way from another server.
	 */
	public function getHeldPlaces() : HeldPlaces{
		return $this->heldPlaces;
	}

	/**
	 * Whether nobody is inside, not even a spectator, and nobody is on their way from another server.
	 */
	public function isEmpty() : bool{
		return count($this) === 0 && count($this->heldPlaces) === 0;
	}

	/**
	 * Whether they are in the arena, as an active player or as a spectator.
	 */
	public function contains(Player $player) : bool{
		return $this->isActivePlayer($player) || $this->isSpectator($player);
	}

	/**
	 * Turns an active player into a spectator, for example when they are eliminated. It does nothing and returns false if
	 * they are not playing.
	 */
	public function moveToSpectators(Player $player) : bool{
		if(!$this->isActivePlayer($player)){
			return false;
		}

		$this->addSpectator($player);

		return true;
	}

	/**
	 * Turns a spectator into an active player, for example when the next round starts. It does nothing and returns false if
	 * they are not spectating.
	 */
	public function moveToActivePlayers(Player $player) : bool{
		if(!$this->isSpectator($player)){
			return false;
		}

		$this->addActivePlayer($player);

		return true;
	}

	/**
	 * Lets the active players see the spectators, for example when the match is over and everyone celebrates together.
	 * Whoever becomes a spectator afterwards is hidden as usual.
	 */
	public function showSpectators() : void{
		foreach($this->activePlayers as $player){
			foreach($this->spectators as $spectator){
				$player->showPlayer($spectator);
			}
		}
	}

	/**
	 * Whether they came to play, even if they are a spectator now.
	 */
	public function isParticipant(Player $player) : bool{
		return isset($this->participants[$player->getId()]);
	}

	/**
	 * Those who came to play, even if they are spectators now. Each of them has a place in the match.
	 *
	 * @return array<int, Player> keyed by entity ID
	 */
	public function getParticipants() : array{
		return $this->participants;
	}

	/**
	 * Takes out anyone, whether they were playing or spectating. Only for whoever implements an {@see Arena}: to take a
	 * player out of a match, use {@see Arena::removePlayer()}.
	 *
	 * @param Closure(Player, bool) : void $onDetach leaves them as they should be outside the arena, and where they should
	 *                                               be. The second argument is whether they were a spectator
	 *
	 * @return bool false if they were not in the arena
	 */
	public function detachPlayer(Player $player, Closure $onDetach) : bool{
		if(!$this->contains($player)){
			return false;
		}

		$id = $player->getId();
		$wasSpectator = $this->isSpectator($player);

		unset($this->activePlayers[$id], $this->spectators[$id], $this->respawning[$id], $this->participants[$id], $this->groupIdsByPlayerId[$id]);
		$this->updateVisibility($player);
		$this->leavingPlayers[$id] = new LeavingPlayer($player, $wasSpectator, $onDetach);
		$this->notify($this->leaveHooks, $player, $wasSpectator);
		$this->finishLeaving($id);

		return true;
	}

	/**
	 * Shows or hides a player and each of the others from one another.
	 */
	private function updateVisibility(Player $player) : void{
		foreach($this as $other){
			if($other !== $player){
				$this->updateView($player, $other);
				$this->updateView($other, $player);
			}
		}
	}

	private function updateView(Player $viewer, Player $target) : void{
		$isHidden = $this->contains($viewer) && ($this->isRespawning($target) || ($this->isSpectator($target) && !$this->isSpectator($viewer)));
		if($isHidden){
			$viewer->hidePlayer($target);
		}else{
			$viewer->showPlayer($target);
		}
	}

	/**
	 * @param ObjectSet<Closure(Player, bool) : void> $hooks
	 */
	private function notify(ObjectSet $hooks, Player $player, bool $spectator) : void{
		foreach($hooks as $hook){
			$hook($player, $spectator);
		}
	}

	/**
	 * Whether they are playing, not spectating.
	 */
	public function isActivePlayer(Player $player) : bool{
		return isset($this->activePlayers[$player->getId()]);
	}

	/**
	 * Takes an active player out of the action until they come back, for example for a few seconds after they die. They are
	 * still playing, so their team is not eliminated, but nobody sees them and they can't take part, like a spectator.
	 * It does nothing if they are not playing.
	 */
	public function setRespawning(Player $player, bool $respawning) : void{
		$id = $player->getId();
		if(!isset($this->activePlayers[$id]) || isset($this->respawning[$id]) === $respawning){
			return;
		}

		if($respawning){
			$player->removeCurrentWindow(); // while they can still move items, or they lose what is on the cursor
			$this->respawning[$id] = true;
		}else{
			unset($this->respawning[$id]);
		}
		$this->updateVisibility($player);
	}

	public function isRespawning(Player $player) : bool{
		return isset($this->respawning[$player->getId()]);
	}

	public function isSpectator(Player $player) : bool{
		return isset($this->spectators[$player->getId()]);
	}

	/**
	 * Those who are playing, without the spectators.
	 *
	 * @return array<int, Player> keyed by entity ID
	 */
	public function getActivePlayers() : array{
		return $this->activePlayers;
	}

	/**
	 * Goes through everyone, as they are now: someone can be removed meanwhile.
	 *
	 * @return Traversable<int, Player>
	 */
	public function getIterator() : Traversable{
		return new ArrayIterator($this->getAll());
	}

	/**
	 * How many are in the arena, with the spectators.
	 */
	public function count() : int{
		return count($this->activePlayers) + count($this->spectators);
	}

	/**
	 * Those who are only watching, also after being eliminated.
	 *
	 * @return array<int, Player> keyed by entity ID
	 */
	public function getSpectators() : array{
		return $this->spectators;
	}

	/**
	 * The same players as iterating over this object, for when an array is needed.
	 *
	 * @return array<int, Player> active players and spectators, keyed by entity ID
	 */
	public function getAll() : array{
		return $this->activePlayers + $this->spectators;
	}

	/**
	 * Sends a chat message to everyone.
	 */
	public function broadcastMessage(Translatable|string $message) : void{
		foreach($this as $player){
			$player->sendMessage($message);
		}
	}

	/**
	 * Shows some text to everyone, just above their hotbar.
	 */
	public function broadcastTip(string $tip) : void{
		foreach($this as $player){
			$player->sendTip($tip);
		}
	}

	/**
	 * Shows a title to everyone. The times are in ticks, and by default they are those of the client.
	 */
	public function broadcastTitle(string $title, string $subtitle = "", int $fadeIn = -1, int $stay = -1, int $fadeOut = -1) : void{
		foreach($this as $player){
			$player->sendTitle($title, $subtitle, $fadeIn, $stay, $fadeOut);
		}
	}

	/**
	 * Plays a sound to everyone, each where they are.
	 */
	public function broadcastSound(Sound $sound) : void{
		foreach($this as $player){
			$player->broadcastSound($sound, [$player]);
		}
	}

	/**
	 * Same as {@see self::detachPlayer()}, for everyone. It also finishes with those who were already leaving, so nobody is
	 * inside when it returns.
	 *
	 * @param Closure(Player, bool) : void $onDetach
	 */
	public function detachAll(Closure $onDetach) : void{
		foreach($this as $player){
			try{
				$this->detachPlayer($player, $onDetach);
			}finally{
				$this->detachAll($onDetach); // an error with one of them doesn't leave the rest inside
			}

			return;
		}

		foreach($this->leavingPlayers as $playerId => $leaving){
			$this->finishLeaving($playerId);
		}
	}

	private function finishLeaving(int $playerId) : void{
		$leaving = $this->leavingPlayers[$playerId] ?? null;
		if($leaving === null){
			return; // the arena closed while they were leaving, and it was done then
		}

		unset($this->leavingPlayers[$playerId]);
		($leaving->onDetach)($leaving->player, $leaving->wasSpectator);
		$this->notify($this->postLeaveHooks, $leaving->player, $leaving->wasSpectator);
		$this->heldPlaces->forgetTakenPlace($leaving->player->getUniqueId());
	}
}