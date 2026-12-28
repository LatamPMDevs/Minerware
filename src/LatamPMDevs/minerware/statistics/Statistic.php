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

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\languages\Translator;
use LatamPMDevs\minerware\language\DurationFormatter;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\command\CommandSender;
use function strtolower;

/**
 * What is counted about a player. The value is its column in the database.
 */
enum Statistic : string {

	case WINS = "wins";
	case BOSS_GAMES_WON = "bossGamesWon";
	case MICROGAMES_WON = "microgamesWon";
	case GAMES_PLAYED = "gamesPlayed";
	case MICROGAMES_PLAYED = "microgamesPlayed";
	case TIME_PLAYED = "timePlayed";

	/**
	 * Returns the statistic someone wrote, null if there is none. Capitals don't matter.
	 */
	public static function parse(string $name) : ?self {
		foreach (self::cases() as $statistic) {
			if (strtolower($statistic->value) === strtolower($name)) {
				return $statistic;
			}
		}

		return null;
	}

	public function getNameKey() : string {
		return match ($this) {
			self::WINS => TranslationKeys::TEXT_STATISTICS_WINS,
			self::BOSS_GAMES_WON => TranslationKeys::TEXT_STATISTICS_BOSS_GAMES_WON,
			self::MICROGAMES_WON => TranslationKeys::TEXT_STATISTICS_MICROGAMES_WON,
			self::GAMES_PLAYED => TranslationKeys::TEXT_STATISTICS_GAMES_PLAYED,
			self::MICROGAMES_PLAYED => TranslationKeys::TEXT_STATISTICS_MICROGAMES_PLAYED,
			self::TIME_PLAYED => TranslationKeys::TEXT_STATISTICS_TIME_PLAYED
		};
	}

	public function formatValue(int $value, Translator $translator, ?CommandSender $viewer) : string {
		return $this === self::TIME_PLAYED ? DurationFormatter::format($value, $translator, $viewer) : (string) $value;
	}
}