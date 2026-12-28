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

namespace LatamPMDevs\minerware\join;

use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\item\ItemTag;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\JoinService;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\phase\EndingPhase;
use LatamPMDevs\minerware\event\MatchEndEvent;
use LatamPMDevs\minerware\item\SpecialItems;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskScheduler;
use pocketmine\Server;

/**
 * Takes the players of a match that ended to another one: when they ask for it, or once they have seen the results.
 */
final class PlayAgainListener implements Listener {

	public function __construct(
		private readonly TaskScheduler $scheduler,
		private readonly JoinService $joinService
	) {
	}

	public function onItemUse(PlayerItemUseEvent $event) : void {
		$player = $event->getPlayer();

		if (ItemTag::has($event->getItem(), SpecialItems::TAG_PLAY_AGAIN)) {
			$event->cancel();
			$this->joinService->join($player, $this->joinService->getLastPreferences($player));
		}
	}

	public function onMatchEnd(MatchEndEvent $event) : void {
		$arena = $event->getArena();

		$this->scheduler->scheduleDelayedTask(
			new ClosureTask(fn () => $this->requeuePlayers($arena)),
			EndingPhase::RESULTS_SECONDS * Server::TARGET_TICKS_PER_SECOND
		);
	}

	/**
	 * Whoever already asked for another match keeps waiting for it. If the arena has closed, nobody is inside.
	 */
	private function requeuePlayers(Arena $arena) : void {
		foreach ($arena->getPlayers()->getActivePlayers() as $player) {
			if (!$this->joinService->isSearching($player)) {
				$preferences = $this->joinService->getLastPreferences($player);
				$this->joinService->join($player, $preferences, timeoutSeconds: EndingPhase::SEARCH_SECONDS);
			}
		}
	}
}