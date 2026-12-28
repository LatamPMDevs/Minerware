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

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena\phase\ArenaPhase;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\lobby\ServerLobby;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\option\JoinProperties;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\player\PlayerResetTrait;
use pocketmine\player\Player;
use pocketmine\world\World;
use Ramsey\Uuid\UuidInterface;
use function count;
use function explode;
use function max;

/**
 * Optional base for an {@see Arena}: it handles who comes and goes, the phase and closing, so a game only writes its
 * map, its spawns and its rules. Implement {@see Arena} directly if your game needs to do those differently.
 *
 * @template TPhase of ArenaPhase = ArenaPhase the base class of the phases of your game
 */
abstract class BaseArena implements Arena{
	use PlayerResetTrait;

	private readonly ArenaPlayers $players;
	/** @var ArenaLifecycle<TPhase> */
	private readonly ArenaLifecycle $lifecycle;

	/**
	 * @param ?string $code what players write to enter this match, or null if it has no code
	 */
	public function __construct(
		private readonly UuidInterface $uniqueId,
		private readonly ServerLobby $serverLobby,
		private readonly ?string $code = null
	){
		$this->players = new ArenaPlayers();
		$this->lifecycle = new ArenaLifecycle(
			$this->createInitialPhase(...),
			fn() => $this->players->detachAll($this->sendToLobby(...)),
			fn() => $this->shouldCloseWhenEmpty() && $this->players->isEmpty()
		);
		$this->lifecycle->getPhaseChangeHooks()->add($this->onPhaseChange(...));
		$this->lifecycle->getTickHooks()->add($this->tick(...));
	}

	/**
	 * @return TPhase
	 */
	abstract protected function createInitialPhase() : ArenaPhase;

	/**
	 * Called after a phase ends and before the next one starts.
	 *
	 * @param TPhase $previous
	 * @param TPhase $next
	 */
	protected function onPhaseChange(ArenaPhase $previous, ArenaPhase $next) : void{
	}

	/**
	 * Called every tick, after the phase does its work, for what is the same in all of them, such as a scoreboard.
	 *
	 * @param int $elapsedTicks since the current phase started, as in {@see ArenaPhase::tick()}
	 */
	protected function tick(int $elapsedTicks) : void{
	}

	/**
	 * Whether the arena closes by itself when nobody is left, spectators included. A new match is created when someone
	 * wants to play again, so there is no need to keep an empty one.
	 */
	protected function shouldCloseWhenEmpty() : bool{
		return true;
	}

	/**
	 * Teleports a player into the arena and gets them ready. Called before they count as inside.
	 *
	 * @return bool false if they could not be teleported, so they do not join
	 */
	abstract protected function spawnPlayer(Player $player) : bool;

	/**
	 * Same as {@see self::spawnPlayer()}, for a spectator. By default, nobody can spectate.
	 */
	protected function spawnSpectator(Player $player) : bool{
		return false;
	}

	/**
	 * Called after a player or spectator leaves, for whatever reason, and before {@see self::resetLeavingPlayer()}. They no
	 * longer count as inside.
	 *
	 * @param bool $wasSpectator whether they were only watching, also after being eliminated
	 */
	protected function onPlayerLeave(Player $player, bool $wasSpectator) : void{
	}

	/**
	 * Leaves whoever is going out as they should be outside the arena.
	 */
	protected function resetLeavingPlayer(Player $player) : void{
		$this->resetPlayer($player, $player->getServer()->getGamemode());
	}

	final public function getUniqueId() : UuidInterface{
		return $this->uniqueId;
	}

	/**
	 * The first part of the unique ID, short enough to show to people.
	 */
	public function getShortId() : string{
		return explode("-", $this->uniqueId->toString())[0];
	}

	final public function getCode() : ?string{
		return $this->code;
	}

	/**
	 * By default, a match with a code is private.
	 */
	public function isPrivate() : bool{
		return $this->code !== null;
	}

	public function isSpectatable() : bool{
		return !$this->isPrivate();
	}

	final public function getPlayers() : ArenaPlayers{
		return $this->players;
	}

	/**
	 * @return ArenaLifecycle<TPhase>
	 */
	final public function getLifecycle() : ArenaLifecycle{
		return $this->lifecycle;
	}

	/**
	 * @return TPhase
	 */
	public function getPhase() : ArenaPhase{
		return $this->lifecycle->getPhase();
	}

	/**
	 * Ends the current phase and starts another one. It does nothing if the arena is closed.
	 *
	 * @param TPhase $phase
	 */
	final public function setPhase(ArenaPhase $phase) : void{
		$this->lifecycle->setPhase($phase);
	}

	/**
	 * Tells {@see ArenaManager::getMatchStartHooks()} that the match begins.
	 */
	final public function notifyMatchStart() : void{
		$this->lifecycle->notifyMatchStart();
	}

	/**
	 * Tells {@see ArenaManager::getMatchEndHooks()} that the match is over.
	 *
	 * @param array<Player> $winners
	 */
	final public function notifyMatchEnd(array $winners) : void{
		$this->lifecycle->notifyMatchEnd($winners);
	}

	/**
	 * Whether {@see self::notifyMatchStart()} has been called.
	 */
	final public function hasMatchStarted() : bool{
		return $this->lifecycle->hasMatchStarted();
	}

	/**
	 * How long the match has lasted, or how long it lasted if it is over.
	 */
	final public function getMatchDurationSeconds() : int{
		return $this->lifecycle->getMatchDurationSeconds();
	}

	/**
	 * Whether the arena is closed, or everyone is being taken out to close it.
	 */
	final public function isClosed() : bool{
		return $this->lifecycle->isClosed();
	}

	public function getEventHandler() : ?ArenaEventHandler{
		return null;
	}

	/**
	 * Those who were eliminated and are still inside keep their place, since they may play the next round.
	 */
	public function getRemainingSlots() : int{
		return max(0, $this->getMaxPlayers() - count($this->players->getParticipants()) - count($this->players->getHeldPlaces()));
	}

	public function isArenaWorld(World $world) : bool{
		return $world === $this->getWorld();
	}

	public function isJoinable() : bool{
		return $this->lifecycle->isOpen() && $this->getPhase()->isJoinable();
	}

	/**
	 * By default, it says nothing: players can't ask for a match like this one.
	 */
	public function getJoinProperties() : JoinProperties{
		return new JoinProperties();
	}

	final public function addPlayer(Player $player) : bool{
		$heldPlaces = $this->players->getHeldPlaces();
		$canEnter = $this->isJoinable() || ($this->lifecycle->isOpen() && $heldPlaces->isReturning($player->getUniqueId()));
		$hasPlace = $this->getRemainingSlots() !== 0 || $heldPlaces->isHeld($player->getUniqueId());
		if(!$canEnter || !$hasPlace || $this->players->contains($player) || !$this->spawnPlayer($player) || !$this->canStay($player)){
			return false;
		}

		$this->players->addActivePlayer($player);

		return $this->players->contains($player);
	}

	final public function addSpectator(Player $player) : bool{
		if(!$this->lifecycle->isOpen() || $this->players->contains($player) || !$this->spawnSpectator($player) || !$this->canStay($player)){
			return false;
		}

		$this->players->addSpectator($player);

		return $this->players->contains($player);
	}

	/**
	 * Something can happen while a player is teleported: they disconnect, or the arena closes.
	 */
	private function canStay(Player $player) : bool{
		if(!$player->isOnline()){
			return false;
		}
		if($this->lifecycle->isOpen()){
			return true;
		}

		$this->resetLeavingPlayer($player);
		$this->serverLobby->send($player);

		return false;
	}

	final public function removePlayer(Player $player) : void{
		$this->players->detachPlayer($player, $this->sendToLobby(...));
	}

	final public function removePlayerWithoutTeleport(Player $player) : void{
		$this->players->detachPlayer($player, $this->finishLeaving(...));
	}

	private function sendToLobby(Player $player, bool $wasSpectator) : void{
		$this->finishLeaving($player, $wasSpectator);
		if($player->isOnline()){
			$this->serverLobby->send($player);
		}
	}

	private function finishLeaving(Player $player, bool $wasSpectator) : void{
		$this->onPlayerLeave($player, $wasSpectator);
		$this->resetLeavingPlayer($player);
	}

	/**
	 * Ends the arena: everyone goes back to the lobby and its worlds are removed.
	 */
	final public function close() : void{
		$this->lifecycle->close();
	}
}