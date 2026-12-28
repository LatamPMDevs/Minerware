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

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\entity\EntityRemovalRequests;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\leaderboard\LeaderboardManager;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\leaderboard\LeaderboardSettings;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\storage\PlayerStorage;
use LatamPMDevs\minerware\storage\SkinStorage;
use pocketmine\plugin\PluginBase;

/**
 * Creates a leaderboard for each statistic and period, for staff to place the ones they want.
 */
final class LeaderboardFactory {

	public const TOP_NPC_RANKS = 3;

	public function __construct(
		private readonly PluginBase $plugin,
		private readonly PlayerStorage $storage,
		private readonly SkinStorage $skins,
		private readonly Messenger $messenger,
		private readonly EntityRemovalRequests $removalRequests
	) {
	}

	/**
	 * Returns the name that tells a leaderboard from the others, saved with what shows it.
	 */
	public static function getName(Statistic $statistic, LeaderboardPeriod $period) : string {
		return $statistic->value . ":" . $period->value;
	}

	public function createLeaderboards() : LeaderboardManager {
		return new LeaderboardManager($this->plugin, $this->createAllSettings(), $this->skins->loadSkin(...));
	}

	/**
	 * @return non-empty-array<string, LeaderboardSettings> the first one, with the first case of both enums, is the default
	 */
	private function createAllSettings() : array {
		$settings = [];

		foreach (Statistic::cases() as $statistic) {
			foreach (LeaderboardPeriod::cases() as $period) {
				$settings[self::getName($statistic, $period)] = $this->createSettings($statistic, $period);
			}
		}

		return $settings;
	}

	private function createSettings(Statistic $statistic, LeaderboardPeriod $period) : LeaderboardSettings {
		return (new StatisticLeaderboard($statistic, $period, $this->storage, $this->messenger, $this->removalRequests))->createSettings();
	}
}