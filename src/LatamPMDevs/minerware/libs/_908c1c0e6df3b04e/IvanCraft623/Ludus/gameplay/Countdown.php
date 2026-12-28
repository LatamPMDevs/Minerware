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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\gameplay;

use InvalidArgumentException;
use pocketmine\Server;
use function ceil;
use function max;

/**
 * Counts down the seconds that are left. It only advances when {@see self::tick()} is called.
 */
final class Countdown{

	private int $remainingTicks = 0;

	private bool $running = false;

	private bool $paused = false;
	private bool $finished = false;

	private bool $onWholeSecond = false;

	/**
	 * Starts counting from $durationSeconds, also if it was already running.
	 */
	public function start(int $durationSeconds) : self{
		if($durationSeconds < 0){
			throw new InvalidArgumentException("Duration must be non-negative, got $durationSeconds");
		}

		$this->remainingTicks = $durationSeconds * Server::TARGET_TICKS_PER_SECOND;
		$this->running = true;
		$this->finished = false;
		$this->onWholeSecond = true;

		return $this;
	}

	/**
	 * Advances the countdown by one tick.
	 *
	 * @return bool true when the countdown reaches zero on this tick
	 */
	public function tick() : bool{
		if(!$this->running || $this->paused){
			return false;
		}

		$previousSeconds = $this->getRemainingSeconds();

		$this->remainingTicks = max(0, $this->remainingTicks - 1);
		if($this->remainingTicks === 0){
			$this->running = false;
			$this->finished = true;
			return true;
		}
		$this->onWholeSecond = $this->getRemainingSeconds() !== $previousSeconds;

		return false;
	}

	/**
	 * Shortens the remaining time to $maxSeconds if it is currently longer.
	 */
	public function shortenTo(int $maxSeconds) : bool{
		if($maxSeconds < 0){
			throw new InvalidArgumentException("Max seconds must be non-negative, got $maxSeconds");
		}

		$maxTicks = $maxSeconds * Server::TARGET_TICKS_PER_SECOND;
		if(!$this->running || $this->remainingTicks <= $maxTicks){
			return false;
		}

		$this->remainingTicks = $maxTicks;
		$this->onWholeSecond = true;

		return true;
	}

	/**
	 * Stops the countdown, which is no longer paused either. {@see self::start()} starts it again.
	 */
	public function reset() : self{
		$this->remainingTicks = 0;
		$this->running = false;
		$this->paused = false;
		$this->finished = false;
		return $this;
	}

	public function isPaused() : bool{
		return $this->paused;
	}

	/**
	 * Holds the countdown where it is until it is resumed, even if it is started again meanwhile.
	 */
	public function setPaused(bool $paused = true) : self{
		$this->paused = $paused;
		return $this;
	}

	/**
	 * Whether it was started and has not reached zero, also while it is paused.
	 */
	public function isRunning() : bool{
		return $this->running;
	}

	/**
	 * Whether it reached zero. It is false if it was never started.
	 */
	public function isFinished() : bool{
		return $this->finished;
	}

	public function getRemainingTicks() : int{
		return $this->remainingTicks;
	}

	/**
	 * Rounded up, so it is only 0 at the end.
	 */
	public function getRemainingSeconds() : int{
		return (int) ceil($this->remainingTicks / Server::TARGET_TICKS_PER_SECOND);
	}

	/**
	 * Whether {@see self::getRemainingSeconds()} has just changed, to announce each second once: right after starting, and
	 * when the last {@see self::tick()} went past a whole second. It is false while paused.
	 */
	public function isOnWholeSecond() : bool{
		return $this->running && !$this->paused && $this->onWholeSecond;
	}
}