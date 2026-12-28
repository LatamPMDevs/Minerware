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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\arena;

use Closure;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\arena\phase\ArenaPhase;
use LogicException;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\utils\ObjectSet;
use function array_values;
use function intdiv;

/**
 * The phase an {@see Arena} is in, and whether it is still open. It announces what happens to the arena, so the arena
 * does not have to know who manages it: {@see ArenaManager} follows its hooks, as it does with {@see ArenaPlayers}.
 *
 * @template TPhase of ArenaPhase = ArenaPhase
 */
final class ArenaLifecycle{

	/** @var ?TPhase */
	private ?ArenaPhase $phase = null;

	private int $phaseElapsedTicks = 0;

	private bool $started = false;

	private bool $changingPhase = false;

	private bool $closing = false;

	private bool $closed = false;

	private bool $matchRunning = false;

	/** Ticks since the last match started, or null if none has. */
	private ?int $matchTicks = null;

	/** @var ObjectSet<Closure(TPhase, TPhase) : void> */
	private readonly ObjectSet $phaseChangeHooks;

	/** @var ObjectSet<Closure(TPhase) : void> */
	private readonly ObjectSet $phaseStartHooks;

	/** @var ObjectSet<Closure(int) : void> */
	private readonly ObjectSet $tickHooks;

	/** @var ObjectSet<Closure() : void> */
	private readonly ObjectSet $matchStartHooks;

	/** @var ObjectSet<Closure(list<Player>, int) : void> */
	private readonly ObjectSet $matchEndHooks;

	/** @var ObjectSet<Closure() : void> */
	private readonly ObjectSet $closeHooks;

	/** @var ObjectSet<Closure() : void> */
	private readonly ObjectSet $releaseHooks;

	/**
	 * @param Closure() : TPhase $createInitialPhase called the first time the phase is needed
	 * @param Closure() : void   $release            takes everyone out of the arena
	 * @param ?Closure() : bool  $isAbandoned        asked every tick: the arena closes when it returns true
	 */
	public function __construct(
		private readonly Closure $createInitialPhase,
		private readonly Closure $release,
		private readonly ?Closure $isAbandoned = null
	){
		$this->phaseChangeHooks = new ObjectSet();
		$this->phaseStartHooks = new ObjectSet();
		$this->tickHooks = new ObjectSet();
		$this->matchStartHooks = new ObjectSet();
		$this->matchEndHooks = new ObjectSet();
		$this->closeHooks = new ObjectSet();
		$this->releaseHooks = new ObjectSet();
	}

	/**
	 * Called when the phase changes, after the previous one ends and before the next one, the second argument, starts.
	 *
	 * @return ObjectSet<Closure(TPhase, TPhase) : void>
	 */
	public function getPhaseChangeHooks() : ObjectSet{
		return $this->phaseChangeHooks;
	}

	/**
	 * Called after a phase starts, the first one included. Not for a phase that goes to another one as soon as it starts.
	 *
	 * @return ObjectSet<Closure(TPhase) : void>
	 */
	public function getPhaseStartHooks() : ObjectSet{
		return $this->phaseStartHooks;
	}

	/**
	 * Called every tick, once the current phase has done its work, with the ticks since that phase started, as in
	 * {@see ArenaPhase::tick()}.
	 *
	 * @return ObjectSet<Closure(int) : void>
	 */
	public function getTickHooks() : ObjectSet{
		return $this->tickHooks;
	}

	/**
	 * @return ObjectSet<Closure() : void>
	 */
	public function getMatchStartHooks() : ObjectSet{
		return $this->matchStartHooks;
	}

	/**
	 * Called with the winners and how many seconds the match lasted.
	 *
	 * @return ObjectSet<Closure(list<Player>, int) : void>
	 */
	public function getMatchEndHooks() : ObjectSet{
		return $this->matchEndHooks;
	}

	/**
	 * Called when the arena is about to close, while everyone is inside and its world is loaded.
	 *
	 * @return ObjectSet<Closure() : void>
	 */
	public function getCloseHooks() : ObjectSet{
		return $this->closeHooks;
	}

	/**
	 * Called once the arena is closed, with nobody inside, so its worlds can be removed.
	 *
	 * @return ObjectSet<Closure() : void>
	 */
	public function getReleaseHooks() : ObjectSet{
		return $this->releaseHooks;
	}

	/**
	 * @return TPhase
	 */
	public function getPhase() : ArenaPhase{
		return $this->phase ??= ($this->createInitialPhase)();
	}

	/**
	 * Starts the first phase.
	 *
	 * @internal used by {@see ArenaManager::registerArena()}
	 */
	public function start() : void{
		if($this->started || $this->closing){
			return;
		}

		$this->started = true;
		$this->startPhase($this->getPhase());
	}

	/**
	 * Ends the current phase and starts another one. It does nothing if the arena is not open. Don't call it from
	 * {@see ArenaPhase::stop()} or {@see self::getPhaseChangeHooks()}, because the next phase is already chosen.
	 *
	 * @param TPhase $phase
	 */
	public function setPhase(ArenaPhase $phase) : void{
		if(!$this->isOpen()){
			return;
		}
		if($this->changingPhase){
			throw new LogicException("Can't change the phase while it is already changing, in stop() or in a phase change hook");
		}

		$previous = $this->getPhase();
		$this->changingPhase = true;
		try{
			$previous->stop();
			if($this->closing){
				return; // the phase closed the arena on its way out
			}

			foreach($this->phaseChangeHooks as $hook){
				$hook($previous, $phase);
				if($this->closing){
					return;
				}
			}
		}finally{
			$this->changingPhase = false;
		}

		$this->startPhase($phase);
	}

	/**
	 * @param TPhase $phase
	 */
	private function startPhase(ArenaPhase $phase) : void{
		$this->phase = $phase;
		$this->phaseElapsedTicks = 0;
		$phase->start();
		if($this->phase !== $phase || $this->closing){
			return; // it went straight to another one, or closed the arena
		}

		foreach($this->phaseStartHooks as $hook){
			$hook($phase);
			if($this->phase !== $phase || $this->closing){
				return; // the rest have already heard about the new one
			}
		}
	}

	/**
	 * Advances the current phase by 1 tick.
	 *
	 * @internal used by {@see ArenaManager::tick()}
	 */
	public function tick() : void{
		if(!$this->isOpen()){
			return;
		}
		if($this->isAbandoned !== null && ($this->isAbandoned)()){
			$this->close();
			return;
		}

		if($this->matchRunning){
			$this->matchTicks++;
		}

		$phase = $this->getPhase();
		$elapsedTicks = $this->phaseElapsedTicks++;
		/** @var ?TPhase $nextPhase a phase only goes to others of the same game */
		$nextPhase = $phase->tick($elapsedTicks);
		if($nextPhase === $phase){
			throw new LogicException($phase::class . "::tick() returned itself. Return null to stay in the same phase");
		}
		if($nextPhase !== null && $phase === $this->phase){ // a phase that has already ended doesn't choose the next one
			$this->setPhase($nextPhase);
		}

		foreach($this->tickHooks as $hook){
			if($this->phase !== $phase || $this->closing){
				return; // the next one has its own ticks
			}
			$hook($elapsedTicks);
		}
	}

	/**
	 * Says that a match begins. An arena can have several, one after another.
	 */
	public function notifyMatchStart() : void{
		if($this->matchRunning){
			throw new LogicException("A match has already started. Call notifyMatchEnd() before starting another one");
		}

		$this->matchRunning = true;
		$this->matchTicks = 0;

		foreach($this->matchStartHooks as $hook){
			$hook();
		}
	}

	/**
	 * Says that the match is over.
	 *
	 * @param array<Player> $winners
	 */
	public function notifyMatchEnd(array $winners) : void{
		if(!$this->matchRunning){
			throw new LogicException("No match is running. Call notifyMatchStart() when it starts, and notifyMatchEnd() only once");
		}

		$this->matchRunning = false;
		$winners = array_values($winners);
		$durationSeconds = $this->getMatchDurationSeconds();

		foreach($this->matchEndHooks as $hook){
			$hook($winners, $durationSeconds);
		}
	}

	/**
	 * Whether a match has started, even if it is already over.
	 */
	public function hasMatchStarted() : bool{
		return $this->matchTicks !== null;
	}

	/**
	 * Whether the last match has ended and no other has started, so the arena may be about to close.
	 */
	public function isMatchOver() : bool{
		return $this->matchTicks !== null && !$this->matchRunning;
	}

	/**
	 * How long the match has lasted, or how long it lasted if it is over.
	 */
	public function getMatchDurationSeconds() : int{
		return intdiv($this->matchTicks ?? 0, Server::TARGET_TICKS_PER_SECOND);
	}

	/**
	 * Closes the arena: the close hooks run first, then the phase ends, and then everyone is taken out and the
	 * release hooks run. If a match was running, it ends without winners.
	 */
	public function close() : void{
		if($this->closing){
			return;
		}

		$this->closing = true;
		try{
			foreach($this->closeHooks as $hook){
				$hook();
			}
			if($this->started && !$this->changingPhase){
				$this->getPhase()->stop();
			}
			if($this->matchRunning){
				$this->notifyMatchEnd([]);
			}
		}finally{
			$this->finishClosing(); // even after an error, nobody stays inside
		}
	}

	private function finishClosing() : void{
		$this->closed = true;
		try{
			($this->release)();
		}finally{
			foreach($this->releaseHooks as $hook){
				$hook();
			}
		}
	}

	/**
	 * Whether the current phase has started and has not stopped yet.
	 */
	public function isPhaseRunning() : bool{
		return $this->isOpen() && !$this->changingPhase;
	}

	/**
	 * Whether the first phase has started and nobody has asked to close the arena.
	 */
	public function isOpen() : bool{
		return $this->started && !$this->closing;
	}

	/**
	 * Whether the last phase is over, so everyone is being taken out or is already out.
	 */
	public function isClosed() : bool{
		return $this->closed;
	}
}