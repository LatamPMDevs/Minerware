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

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\gameplay\CombatTracker;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\gameplay\PlayerScores;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\player\Player;

/**
 * A microgame where players kill each other: whoever dies loses, also by falling, and whoever hit them last gets the kill.
 */
abstract class CombatMicrogame extends Microgame {
	use LosesInVoid {
		onPlayerFallIntoVoid as private loseInVoid;
	}

	private const COMBAT_SECONDS = 10.0;

	private readonly PlayerScores $kills;

	private readonly CombatTracker $combatTracker;

	public function __construct(Arena $arena) {
		parent::__construct($arena);
		$this->kills = new PlayerScores();
		$this->combatTracker = new CombatTracker($arena->getPlayers(), self::COMBAT_SECONDS);
	}

	/**
	 * The language key of the message sent to whoever kills a player.
	 */
	abstract protected function getKillMessageKey() : string;

	public function getAllowedActions() : array {
		return [PlayerAction::ATTACK_PLAYERS, PlayerAction::TAKE_DAMAGE];
	}

	public function getKills(Player $player) : int {
		return $this->kills->getScore($player);
	}

	protected function sendSummary(Player $player) : void {
		$this->sendTopScorers($player, TranslationKeys::MICROGAME_TOP_KILLER, Placeholders::KILL_COUNT, $this->kills->getOrderedScores());
	}

	protected function creditKill(Player $killer, Player $victim) : void {
		$this->kills->addScore($killer);
		$this->messenger->sendPlain($killer, $this->getKillMessageKey(), [Placeholders::PLAYER => $victim->getName()]);
		$this->messenger->sendPlain($victim, TranslationKeys::MICROGAME_YOU_WERE_SLAIN, [Placeholders::PLAYER => $killer->getName()]);
	}

	/**
	 * Called when damage kills someone and nobody gets the kill. Falling into the void does not count.
	 */
	protected function onDeathWithoutKiller(Player $victim) : void {
	}

	/**
	 * @priority MONITOR
	 */
	public function onEntityDamageByEntity(EntityDamageByEntityEvent $event) : void {
		$victim = $event->getEntity();
		$damager = $event->getDamager();
		if ($victim instanceof Player && $damager instanceof Player && $this->isPlaying($victim)) {
			$this->combatTracker->recordHit($victim, $damager);
		}
	}

	public function onPlayerFallIntoVoid(EntityDamageEvent $event, Player $player) : void {
		$killer = $this->isPlaying($player) ? $this->combatTracker->getAttacker($player) : null;
		if ($killer === null) {
			$this->loseInVoid($event, $player);
			return;
		}

		$event->cancel();
		$this->creditKill($killer, $player);
		$this->cageAsLoser($player);
	}

	public function onPlayerDeath(EntityDamageEvent $event, Player $victim, ?Player $killer) : void {
		$killer ??= $this->combatTracker->getAttacker($victim);

		$event->cancel();
		if ($killer !== null) {
			$this->creditKill($killer, $victim);
		} else {
			$this->onDeathWithoutKiller($victim);
		}
		$this->cageAsLoser($victim);
	}
}