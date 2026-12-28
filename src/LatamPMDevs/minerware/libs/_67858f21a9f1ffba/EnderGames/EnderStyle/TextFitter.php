<?php

/*
 *  ______           _           _____ _         _
 * |  ____|         | |         / ____| |       | |
 * | |__   _ __   __| | ___ _ _| (___ | |_ _   _| | ___
 * |  __| | '_ \ / _` |/ _ \ '__\___ \| __| | | | |/ _ \
 * | |____| | | | (_| |  __/ |  ____) | |_| |_| | |  __/
 * |______|_| |_|\__,_|\___|_| |_____/ \__|\__, |_|\___|
 *                                          __/ |
 *                                         |___/
 *
 * A PocketMine-MP virion for runtime-themeable, surface-aware text styling.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author IvanCraft623
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\EnderGames\EnderStyle;

use pocketmine\utils\TextFormat;
use function array_fill;
use function count;
use function explode;
use function implode;
use function mb_check_encoding;
use function mb_scrub;
use function mb_strlen;
use function mb_substr;
use function preg_split;
use const PREG_SPLIT_NO_EMPTY;

/**
 * Visible-width measurement and line truncation without counting or splitting Minecraft formatting codes (`§x`).
 */
final class TextFitter{

	private function __construct(){
	}

	/**
	 * Counts visible characters across a rendered text, excluding formatting codes (`§x`) and lone `§`.
	 *
	 * @phpstan-return int<0, max>
	 */
	public static function visibleLength(string $text) : int{
		return mb_strlen(Formatting::stripCodes($text), "UTF-8");
	}

	/**
	 * Cuts every line of a rendered text to `$maxVisibleChars` visible characters (formatting codes do not count),
	 * ending a cut line with `$ellipsis` when `$maxVisibleChars` allows it. Form buttons clip what does not fit.
	 */
	public static function fit(string $text, int $maxVisibleChars, string $ellipsis = "...") : string{
		if($maxVisibleChars < 0){
			throw new \InvalidArgumentException("Max visible length must be 0 or more, got $maxVisibleChars");
		}
		$lines = explode(TextFormat::EOL, Formatting::normalizeLineEndings($text));
		if($maxVisibleChars === 0){
			return implode(TextFormat::EOL, array_fill(0, count($lines), ""));
		}

		$ellipsisChars = self::visibleLength($ellipsis);
		$useEllipsis = $ellipsisChars > 0 && $maxVisibleChars > $ellipsisChars;
		$keep = $useEllipsis ? $maxVisibleChars - $ellipsisChars : $maxVisibleChars;

		foreach($lines as $index => $line){
			if(!Formatting::containsRawCodes($line)){
				$cleanLine = mb_check_encoding($line, "UTF-8") ? $line : mb_scrub($line, "UTF-8");
				if(mb_strlen($cleanLine, "UTF-8") <= $maxVisibleChars){
					$lines[$index] = $cleanLine;
					continue;
				}
				$lines[$index] = mb_substr($cleanLine, 0, $keep, "UTF-8") . ($useEllipsis ? $ellipsis : "");
				continue;
			}

			if(mb_strlen(Formatting::stripCodes($line), "UTF-8") <= $maxVisibleChars){
				$lines[$index] = mb_check_encoding($line, "UTF-8") ? $line : mb_scrub($line, "UTF-8");
				continue;
			}

			$chars = preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY);
			if($chars === false){
				$chars = preg_split('//u', mb_scrub($line, "UTF-8"), -1, PREG_SPLIT_NO_EMPTY);
			}
			$cut = "";
			$visible = 0;
			for($n = 0, $count = $chars === false ? 0 : count($chars); $n < $count && $visible < $keep; ++$n){
				$char = $chars[$n];
				if($char === TextFormat::ESCAPE){
					if($n + 1 < $count){
						$cut .= $char . $chars[++$n];
					}
				}else{
					$cut .= $char;
					++$visible;
				}
			}
			$lines[$index] = $useEllipsis ? $cut . $ellipsis : $cut;
		}
		return implode(TextFormat::EOL, $lines);
	}
}