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

namespace LatamPMDevs\minerware\language;

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\languages\Translator;
use pocketmine\command\CommandSender;
use function count;
use function implode;
use function intdiv;

/**
 * Writes durations such as "1 hour, 5 minutes".
 */
final class DurationFormatter {

	/** Seconds of each unit => its name for one and for several. */
	private const UNITS = [
		86400 => [TranslationKeys::TEXT_TIME_DAY, TranslationKeys::TEXT_TIME_DAYS],
		3600 => [TranslationKeys::TEXT_TIME_HOUR, TranslationKeys::TEXT_TIME_HOURS],
		60 => [TranslationKeys::TEXT_TIME_MINUTE, TranslationKeys::TEXT_TIME_MINUTES],
		1 => [TranslationKeys::TEXT_TIME_SECOND, TranslationKeys::TEXT_TIME_SECONDS]
	];

	/**
	 * Units with nothing are left out.
	 */
	public static function format(int $seconds, Translator $translator, ?CommandSender $viewer) : string {
		$parts = [];

		foreach (self::UNITS as $unitSeconds => [$singularKey, $pluralKey]) {
			$amount = intdiv($seconds, $unitSeconds);
			if ($amount !== 0) {
				$parts[] = "$amount " . $translator->translate($viewer, $amount === 1 ? $singularKey : $pluralKey);
			}

			$seconds %= $unitSeconds;
		}

		return count($parts) === 0 ? "0 " . $translator->translate($viewer, TranslationKeys::TEXT_TIME_SECONDS) : implode(", ", $parts);
	}
}