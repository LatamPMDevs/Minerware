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

use DateTimeImmutable;
use LatamPMDevs\minerware\language\TranslationKeys;

/**
 * The days a leaderboard adds up. The value is how it is written in a command.
 */
enum LeaderboardPeriod : string {

	public const DATE_FORMAT = "Y-m-d";

	case ALL_TIME = "all-time";
	case MONTHLY = "monthly";
	case WEEKLY = "weekly";
	case DAILY = "daily";

	/**
	 * Returns the first day of the current period, as it is in the database, or null if it has no beginning.
	 */
	public function getFirstDay(DateTimeImmutable $today) : ?string {
		return match ($this) {
			self::ALL_TIME => null,
			self::MONTHLY => $today->format("Y-m-01"),
			self::WEEKLY => $today->modify("monday this week")->format(self::DATE_FORMAT),
			self::DAILY => $today->format(self::DATE_FORMAT)
		};
	}

	public function getNameKey() : string {
		return match ($this) {
			self::ALL_TIME => TranslationKeys::LEADERBOARD_PERIOD_ALL_TIME,
			self::MONTHLY => TranslationKeys::LEADERBOARD_PERIOD_MONTHLY,
			self::WEEKLY => TranslationKeys::LEADERBOARD_PERIOD_WEEKLY,
			self::DAILY => TranslationKeys::LEADERBOARD_PERIOD_DAILY
		};
	}
}
