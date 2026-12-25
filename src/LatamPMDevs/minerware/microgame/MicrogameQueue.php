<?php

/*
 *  ███╗   ███╗██╗███╗   ██╗███████╗██████╗ ██╗    ██╗ █████╗ ██████╗ ███████╗
 *  ████╗ ████║██║████╗  ██║██╔════╝██╔══██╗██║    ██║██╔══██╗██╔══██╗██╔════╝
 *  ██╔████╔██║██║██╔██╗ ██║█████╗  ██████╔╝██║ █╗ ██║███████║██████╔╝█████╗
 *  ██║╚██╔╝██║██║██║╚██╗██║██╔══╝  ██╔══██╗██║███╗██║██╔══██║██╔══██╗██╔══╝
 *  ██║ ╚═╝ ██║██║██║ ╚████║███████╗██║  ██║╚███╔███╔╝██║  ██║██║  ██║███████╗
 *  ╚═╝     ╚═╝╚═╝╚═╝  ╚═══╝╚══════╝╚═╝  ╚═╝ ╚══╝╚══╝ ╚═╝  ╚═╝╚═╝  ╚═╝╚══════╝
 *
 * A game written in PHP for PocketMine-MP software.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author LatamPMDevs
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\microgame;

use InvalidArgumentException;
use LogicException;
use pocketmine\utils\AssumptionFailedError;
use function array_rand;
use function array_search;
use function array_slice;
use function array_splice;
use function count;
use function shuffle;

/**
 * The microgames of one match, in the order they are played: the normal ones and then a boss game.
 */
final class MicrogameQueue {

	/** @var list<class-string<Microgame>> */
	private array $microgames;

	private int $startedCount = 0;

	/**
	 * @param list<class-string<Microgame>> $normalMicrogames
	 * @param class-string<Microgame> $bossGame
	 */
	public function __construct(array $normalMicrogames, string $bossGame) {
		$this->microgames = [...$normalMicrogames, $bossGame];
	}

	/**
	 * Every normal microgame, shuffled, and one of the boss games.
	 */
	public static function create(MicrogameRegistry $registry) : self {
		$normalMicrogames = $registry->getByType(MicrogameType::NORMAL);
		$bossGames = $registry->getByType(MicrogameType::BOSS);
		if (count($bossGames) === 0) {
			throw new AssumptionFailedError("No boss games are registered");
		}

		shuffle($normalMicrogames);

		return new self($normalMicrogames, $bossGames[array_rand($bossGames)]);
	}

	/**
	 * Returns the microgame that comes next, or null when all were played.
	 *
	 * @return ?class-string<Microgame>
	 */
	public function getNext() : ?string {
		return $this->microgames[$this->startedCount] ?? null;
	}

	/**
	 * Returns the microgame that comes next, which counts as started.
	 *
	 * @return class-string<Microgame>
	 */
	public function takeNext() : string {
		$next = $this->getNext() ?? throw new LogicException("There is no microgame left");

		$this->startedCount++;

		return $next;
	}

	public function getStartedCount() : int {
		return $this->startedCount;
	}

	/**
	 * How many there are before the last one, which is the boss game.
	 */
	public function getNormalCount() : int {
		return count($this->microgames) - 1;
	}

	/**
	 * Keeps only this many normal microgames. Only before the first one starts.
	 */
	public function limit(int $normalCount) : void {
		if ($this->startedCount > 0) {
			throw new LogicException("The queue has already started");
		}
		if ($normalCount < 1 || $normalCount > $this->getNormalCount()) {
			throw new InvalidArgumentException("The queue holds from 1 to " . $this->getNormalCount() . " microgames, $normalCount given");
		}

		array_splice($this->microgames, $normalCount, $this->getNormalCount() - $normalCount);
	}

	/**
	 * Plays this microgame next. If it was due later, it swaps places with the one that was next. Otherwise, that one is not played.
	 * The last one never changes: if it is next, this microgame is added before it.
	 *
	 * @param class-string<Microgame> $microgame
	 */
	public function setNext(string $microgame) : void {
		$next = $this->getNext() ?? throw new LogicException("There is no microgame left");
		if ($next === $microgame) {
			return;
		}

		$normalLeft = array_slice($this->microgames, $this->startedCount, $this->getNormalCount() - $this->startedCount);
		$repeated = array_search($microgame, $normalLeft, true);

		if ($repeated !== false) {
			array_splice($this->microgames, $this->startedCount + $repeated, 1, [$next]);
		}
		array_splice($this->microgames, $this->startedCount, count($normalLeft) === 0 ? 0 : 1, [$microgame]);
	}
}
