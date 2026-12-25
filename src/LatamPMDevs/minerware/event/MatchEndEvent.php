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

namespace LatamPMDevs\minerware\event;

use LatamPMDevs\minerware\arena\Arena;
use pocketmine\player\Player;
use function array_udiff;
use function array_values;
use function count;

/**
 * Called when a match ends, also if it was cut short because players left or the arena was closed.
 */
final class MatchEndEvent extends ArenaEvent {

	/**
	 * @param list<Player> $winners more than one if they are tied, nobody if the match was cut short
	 * @param list<Player> $participants whoever played and is still inside
	 */
	public function __construct(
		Arena $arena,
		private readonly array $winners,
		private readonly array $participants,
		private readonly int $durationSeconds
	) {
		parent::__construct($arena);
	}

	public function isCompleted() : bool {
		return count($this->winners) !== 0;
	}

	/**
	 * @return list<Player>
	 */
	public function getWinners() : array {
		return $this->winners;
	}

	/**
	 * Returns whoever did not win, or nobody if the match was cut short.
	 *
	 * @return list<Player>
	 */
	public function getLosers() : array {
		if (!$this->isCompleted()) {
			return [];
		}

		return array_values(array_udiff($this->participants, $this->winners, static fn (Player $a, Player $b) : int => $a->getId() <=> $b->getId()));
	}

	/**
	 * @return list<Player>
	 */
	public function getParticipants() : array {
		return $this->participants;
	}

	public function getDurationSeconds() : int {
		return $this->durationSeconds;
	}
}
