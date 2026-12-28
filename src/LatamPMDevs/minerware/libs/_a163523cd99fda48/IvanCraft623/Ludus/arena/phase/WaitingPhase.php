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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\arena\phase;

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\arena\Arena;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\gameplay\Countdown;
use pocketmine\Server;
use function count;

/**
 * Optional base for the {@see ArenaPhase} before a match: it waits for enough players and counts down. If too many leave,
 * it waits again. It is up to the arena where they wait.
 *
 * @template TArena of Arena
 */
abstract class WaitingPhase extends BasePhase{

	private readonly Countdown $countdown;

	/**
	 * @param TArena $arena
	 */
	public function __construct(protected readonly Arena $arena){
		$this->countdown = new Countdown();
	}

	/**
	 * How many players the countdown needs. It can change at any moment.
	 */
	abstract public function getMinPlayers() : int;

	/**
	 * What the countdown starts from.
	 */
	abstract public function getCountdownSeconds() : int;

	/**
	 * What the countdown is shortened to when the arena is full. By default, it is not.
	 */
	public function getFullCountdownSeconds() : int{
		return $this->getCountdownSeconds();
	}

	/**
	 * Called when the countdown is over.
	 *
	 * @return ?ArenaPhase next phase, or null if the match can't start: count down again, or close the arena here
	 */
	abstract protected function createNextPhase() : ?ArenaPhase;

	public function getName() : string{
		return "waiting";
	}

	public function isJoinable() : bool{
		return true;
	}

	/**
	 * Pause it to hold the match, for example while an admin changes the rules. It only runs while there are enough players.
	 */
	final public function getCountdown() : Countdown{
		return $this->countdown;
	}

	/**
	 * Whether the countdown has started and is not over, also while it is paused.
	 */
	final public function isCountingDown() : bool{
		return $this->countdown->isRunning();
	}

	/**
	 * Starts the match in $seconds or less, also if the countdown was paused.
	 *
	 * @return bool false if the countdown has not started or there are not enough players
	 */
	final public function forceStart(int $seconds) : bool{
		if(!$this->isCountingDown() || !$this->hasEnoughPlayers()){
			return false;
		}

		if($this->countdown->setPaused(false)->shortenTo($seconds) && $seconds > 0){
			$this->onCountdownSecond($seconds); // the next tick is already past it
		}

		return true;
	}

	/**
	 * Called every second while there are not enough players.
	 */
	protected function onWaitingSecond() : void{
	}

	/**
	 * Called every second of the countdown, until there is one left.
	 */
	protected function onCountdownSecond(int $remainingSeconds) : void{
	}

	/**
	 * Called every second while the countdown is paused.
	 */
	protected function onPausedSecond() : void{
	}

	/**
	 * Called when the countdown is shortened because the arena is full.
	 */
	protected function onCountdownShorten() : void{
	}

	/**
	 * Called when too many players leave, so the countdown stops.
	 */
	protected function onCountdownCancel() : void{
	}

	public function tick(int $elapsedTicks) : ?ArenaPhase{
		$isWholeSecond = $elapsedTicks % Server::TARGET_TICKS_PER_SECOND === 0;

		if(!$this->hasEnoughPlayers()){
			if($this->isCountingDown()){
				$this->countdown->reset();
				$this->onCountdownCancel();
			}elseif($isWholeSecond){
				$this->onWaitingSecond();
			}

			return null;
		}
		if($this->countdown->isPaused()){
			if($isWholeSecond){
				$this->onPausedSecond();
			}

			return null;
		}

		if(!$this->isCountingDown()){
			$this->countdown->start($this->getCountdownSeconds());
		}elseif($this->countdown->tick()){
			return $this->createNextPhase();
		}

		if($this->arena->getRemainingSlots() === 0 && $this->countdown->shortenTo($this->getFullCountdownSeconds())){
			$this->onCountdownShorten();
		}
		if($this->countdown->isOnWholeSecond() && $this->countdown->getRemainingSeconds() > 0){
			$this->onCountdownSecond($this->countdown->getRemainingSeconds());
		}

		return null;
	}

	private function hasEnoughPlayers() : bool{
		return count($this->arena->getPlayers()->getActivePlayers()) >= $this->getMinPlayers();
	}
}