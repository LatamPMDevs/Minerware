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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\arena\phase;

use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\arena\Arena;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\arena\ArenaEventHandler;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\arena\ArenaListener;
use pocketmine\player\Player;

/**
 * A part of a match, such as waiting, the countdown, the game or the end. To go to the next one, return it from
 * {@see self::tick()}: this one stops, and then that one starts.
 */
interface ArenaPhase{

	/**
	 * An ID for this phase, such as `"waiting"`.
	 *
	 * @return non-empty-string
	 */
	public function getName() : string;

	/**
	 * Whether new players may join the arena while in this phase.
	 */
	public function isJoinable() : bool;

	/**
	 * What players can do during this phase. {@see ArenaListener} takes care of it.
	 */
	public function getPolicy() : PhasePolicy;

	/**
	 * Handler of the events that only matter during this phase, called after the one of the arena.
	 * Always return the same object: create it in the constructor.
	 */
	public function getEventHandler() : ?ArenaEventHandler;

	/**
	 * Called once when the phase starts. The first phase of an arena starts before anyone is inside.
	 */
	public function start() : void;

	/**
	 * Called after someone joins the arena to play during this phase.
	 */
	public function onPlayerJoin(Player $player) : void;

	/**
	 * Called after someone who was playing leaves the arena during this phase, but not while the arena is being closed.
	 */
	public function onPlayerLeave(Player $player) : void;

	/**
	 * Called after someone joins the arena to watch during this phase.
	 */
	public function onSpectatorJoin(Player $player) : void;

	/**
	 * Same as {@see self::onPlayerLeave()}, for someone who was only watching, also after being eliminated.
	 */
	public function onSpectatorLeave(Player $player) : void;

	/**
	 * Called every server tick while this phase is active.
	 *
	 * @param int $elapsedTicks ticks elapsed since {@see self::start()}
	 * @return ?ArenaPhase next phase to transition to, or null to remain in this phase. Returning itself is an error
	 */
	public function tick(int $elapsedTicks) : ?ArenaPhase;

	/**
	 * Called once, when the arena goes to another phase or closes.
	 */
	public function stop() : void;
}