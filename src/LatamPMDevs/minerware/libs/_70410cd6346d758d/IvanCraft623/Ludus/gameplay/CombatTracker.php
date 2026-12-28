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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\gameplay;

use Closure;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\arena\ArenaPlayers;
use pocketmine\player\Player;
use function hrtime;

/**
 * Remembers who hit each player last, to credit a kill when the victim falls or leaves in the middle of a fight.
 */
final class CombatTracker{

	/** @var array<int, CombatHit> victim entity ID => their last hit */
	private array $hits = [];

	/** @var Closure() : float */
	private readonly Closure $clock;

	/**
	 * @param float              $combatSeconds how long a hit counts
	 * @param ?Closure() : float $clock         current time in seconds, or null for the real time
	 */
	public function __construct(
		private readonly ArenaPlayers $players,
		private readonly float $combatSeconds,
		?Closure $clock = null
	){
		$players->getPostLeaveHooks()->add(fn(Player $player, bool $wasSpectator) => $this->forget($player));
		$this->clock = $clock ?? static fn() : float => hrtime(true) / 1e9;
	}

	public function recordHit(Player $victim, Player $attacker) : void{
		if($victim !== $attacker){
			$this->hits[$victim->getId()] = new CombatHit($attacker->getId(), ($this->clock)());
		}
	}

	/**
	 * Returns who hit this player last, or null if it was too long ago or the attacker is no longer playing.
	 */
	public function getAttacker(Player $victim) : ?Player{
		$hit = $this->hits[$victim->getId()] ?? null;
		if($hit === null || ($this->clock)() - $hit->time > $this->combatSeconds){
			return null;
		}

		return $this->players->getActivePlayers()[$hit->attackerId] ?? null;
	}

	/**
	 * Call it when a player respawns. It happens by itself when they leave the arena.
	 */
	public function forget(Player $player) : void{
		unset($this->hits[$player->getId()]);
	}
}