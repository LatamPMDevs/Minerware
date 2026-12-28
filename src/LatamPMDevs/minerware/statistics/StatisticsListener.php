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

namespace LatamPMDevs\minerware\statistics;

use Closure;
use LatamPMDevs\minerware\event\MatchEndEvent;
use LatamPMDevs\minerware\event\MatchStartEvent;
use LatamPMDevs\minerware\event\MicrogameStartEvent;
use LatamPMDevs\minerware\event\PlayerLeaveArenaEvent;
use LatamPMDevs\minerware\event\PlayerWinMicrogameEvent;
use LatamPMDevs\minerware\microgame\MicrogameType;
use LatamPMDevs\minerware\storage\PlayerStorage;
use LatamPMDevs\minerware\storage\SkinStorage;
use pocketmine\event\Listener;
use pocketmine\player\Player;
use WeakMap;
use function count;

/**
 * Counts what each player does in a match, and saves it when they finish or leave it.
 */
final class StatisticsListener implements Listener {

	/** @var WeakMap<Player, PlayerStatistics> what each player has done in the match they are playing */
	private WeakMap $statistics;

	/**
	 * @param Closure() : void $onSave
	 */
	public function __construct(
		private readonly PlayerStorage $storage,
		private readonly SkinStorage $skins,
		private readonly Closure $onSave
	) {
		$this->statistics = new WeakMap();
	}

	/**
	 * @priority MONITOR
	 */
	public function onMatchStart(MatchStartEvent $event) : void {
		foreach ($event->getParticipants() as $player) {
			$this->statistics[$player] = new PlayerStatistics();
		}
	}

	/**
	 * A match that was cut short does not count as played.
	 *
	 * @priority MONITOR
	 */
	public function onMatchEnd(MatchEndEvent $event) : void {
		foreach ($event->getWinners() as $player) {
			$this->getStatistics($player)?->add(Statistic::WINS);
		}
		foreach ($event->getParticipants() as $player) {
			if ($event->isCompleted()) {
				$this->getStatistics($player)?->add(Statistic::GAMES_PLAYED);
			}
			$this->save($player, $event->getDurationSeconds());
		}
	}

	/**
	 * @priority MONITOR
	 */
	public function onPlayerLeaveArena(PlayerLeaveArenaEvent $event) : void {
		$this->save($event->getPlayer(), $event->getArena()->getMatchDurationSeconds());
	}

	/**
	 * As soon as it starts, since whoever wins it may leave before it ends.
	 *
	 * @priority MONITOR
	 */
	public function onMicrogameStart(MicrogameStartEvent $event) : void {
		foreach ($event->getArena()->getPlayers()->getActivePlayers() as $player) {
			$this->getStatistics($player)?->add(Statistic::MICROGAMES_PLAYED);
		}
	}

	/**
	 * A boss game is a microgame too, so it counts as both.
	 *
	 * @priority MONITOR
	 */
	public function onPlayerWinMicrogame(PlayerWinMicrogameEvent $event) : void {
		$statistics = $this->getStatistics($event->getPlayer());

		$statistics?->add(Statistic::MICROGAMES_WON);
		if ($event->getMicrogame()::getType() === MicrogameType::BOSS) {
			$statistics?->add(Statistic::BOSS_GAMES_WON);
		}
	}

	/**
	 * Returns null if the player is not in a match, or theirs are already saved.
	 */
	private function getStatistics(Player $player) : ?PlayerStatistics {
		return $this->statistics[$player] ?? null;
	}

	private function save(Player $player, int $durationSeconds) : void {
		$statistics = $this->getStatistics($player);
		if ($statistics === null) {
			return;
		}

		$statistics->add(Statistic::TIME_PLAYED, $durationSeconds);
		unset($this->statistics[$player]);
		$this->skins->savePlayerSkin($player); // first, so it is there once they are in a leaderboard
		$this->storage->addStatistics($player, $statistics, $this->onSave);
	}
}
