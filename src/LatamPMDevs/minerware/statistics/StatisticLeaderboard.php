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
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\EnderGames\EnderStyle\Style;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\languages\Translator;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\entity\EntityRemovalRequests;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\leaderboard\entity\LeaderboardEntity;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\leaderboard\Leaderboard;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\leaderboard\LeaderboardEntry;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\leaderboard\LeaderboardSettings;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\storage\PlayerStorage;
use pocketmine\player\Player;
use function count;
use function implode;

/**
 * The best players in one statistic over one period.
 */
final class StatisticLeaderboard {

	private readonly Translator $translator;

	public function __construct(
		private readonly Statistic $statistic,
		private readonly LeaderboardPeriod $period,
		private readonly PlayerStorage $storage,
		private readonly Messenger $messenger,
		private readonly EntityRemovalRequests $removalRequests
	) {
		$this->translator = $messenger->getTranslator();
	}

	public function createSettings() : LeaderboardSettings {
		return new LeaderboardSettings(
			fetchEntries: $this->fetchEntries(...),
			formatText: $this->formatText(...),
			formatTopPlayerTag: $this->formatTopPlayerTag(...),
			onUse: $this->onUse(...)
		);
	}

	/**
	 * @param Closure(list<LeaderboardEntry>) : void $onSuccess
	 * @param Closure() : void $onError
	 */
	private function fetchEntries(Closure $onSuccess, Closure $onError) : void {
		if (!$this->storage->isConnected()) {
			$onError(); // it is closing, and what was saved last refreshes the leaderboards
			return;
		}

		$this->storage->getTopPlayers($this->statistic, $this->period, Leaderboard::DEFAULT_SIZE, $onSuccess, $onError);
	}

	/**
	 * @param list<LeaderboardEntry> $entries
	 */
	private function formatText(?Player $viewer, array $entries) : string {
		$statistic = $this->translator->translate($viewer, $this->statistic->getNameKey());
		$period = $this->translator->translate($viewer, $this->period->getNameKey());
		$lines = [
			$this->translator->translate($viewer, TranslationKeys::LEADERBOARD_TITLE, [Placeholders::STATISTIC => $statistic]),
			$this->translator->translate($viewer, TranslationKeys::LEADERBOARD_SUBTITLE, [Placeholders::PERIOD => $period])
		];

		if (count($entries) === 0) {
			$lines[] = $this->translator->translate($viewer, TranslationKeys::LEADERBOARD_EMPTY);
		}

		foreach ($entries as $index => $entry) {
			$lines[] = $this->translator->translate($viewer, TranslationKeys::LEADERBOARD_LINE, [
				Placeholders::RANK => $index + 1,
				Placeholders::PLAYER => $entry->name,
				Placeholders::SCORE => $this->statistic->formatValue($entry->score, $this->translator, $viewer)
			]);
		}

		return Style::getInstance()->nameTag(implode("\n", $lines));
	}

	/**
	 * @param ?LeaderboardEntry $entry null if nobody has that rank yet
	 */
	private function formatTopPlayerTag(?Player $viewer, int $rank, ?LeaderboardEntry $entry) : string {
		$lines = [$this->translator->translate($viewer, TranslationKeys::LEADERBOARD_NPC_TITLE, [Placeholders::RANK => $rank])];

		if ($entry === null) {
			$lines[] = $this->translator->translate($viewer, TranslationKeys::LEADERBOARD_EMPTY);
		} else {
			$lines[] = $this->translator->translate($viewer, TranslationKeys::LEADERBOARD_NPC_PLAYER, [Placeholders::PLAYER => $entry->name]);
			$lines[] = $this->translator->translate($viewer, TranslationKeys::LEADERBOARD_NPC_SCORE, [
				Placeholders::STATISTIC => $this->translator->translate($viewer, $this->statistic->getNameKey()),
				Placeholders::SCORE => $this->statistic->formatValue($entry->score, $this->translator, $viewer)
			]);
		}

		return Style::getInstance()->nameTag(implode("\n", $lines));
	}

	/**
	 * Tells the player their own score, or removes the entity if they asked for it.
	 */
	private function onUse(Player $player, LeaderboardEntity $entity) : void {
		if (!$this->removalRequests->handleTap($player, $entity)) {
			$this->storage->getScore($player->getUniqueId(), $this->statistic, $this->period, function (int $score) use ($player) : void {
				if ($player->isOnline()) {
					$this->sendScore($player, $score);
				}
			});
		}
	}

	private function sendScore(Player $player, int $score) : void {
		$this->messenger->send($player, TranslationKeys::LEADERBOARD_YOUR_SCORE, [
			Placeholders::STATISTIC => $this->translator->translate($player, $this->statistic->getNameKey()),
			Placeholders::PERIOD => $this->translator->translate($player, $this->period->getNameKey()),
			Placeholders::SCORE => $this->statistic->formatValue($score, $this->translator, $player)
		]);
	}
}