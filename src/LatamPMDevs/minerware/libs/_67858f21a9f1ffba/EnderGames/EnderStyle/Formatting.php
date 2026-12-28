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
use function mb_check_encoding;
use function mb_scrub;
use function preg_match_all;
use function preg_replace;
use function preg_replace_callback;
use function str_contains;
use function str_replace;
use function strtolower;

/**
 * Low-level operations on PocketMine {@see TextFormat} formatting codes, scrubbing invalid UTF-8 cleanly without
 * touching custom glyph codepoints.
 *
 * @internal
 */
final class Formatting{

	private function __construct(){
	}

	public static function containsRawCodes(string $text) : bool{
		return str_contains($text, TextFormat::ESCAPE);
	}

	/**
	 * Strips every `§x` pair and stray `§` character, scrubbing invalid UTF-8 bytes first so partial bytes cannot
	 * recombine across values.
	 */
	public static function stripCodes(string $text) : string{
		if(!mb_check_encoding($text, "UTF-8")){
			$text = mb_scrub($text, "UTF-8");
		}
		if(!str_contains($text, TextFormat::ESCAPE)){
			return $text;
		}
		return preg_replace('/' . TextFormat::ESCAPE . '.|' . TextFormat::ESCAPE . '/u', "", $text) ?? "";
	}

	/**
	 * Returns every `§x` formatting code occurrence in `$text` in order of appearance (including invalid codes).
	 *
	 * @return list<string>
	 */
	public static function extractCodes(string $text) : array{
		if(!str_contains($text, TextFormat::ESCAPE)){
			return [];
		}
		$pattern = '/' . TextFormat::ESCAPE . './u';
		$matched = preg_match_all($pattern, $text, $matches);
		if($matched === false){
			$matched = preg_match_all($pattern, mb_scrub($text, "UTF-8"), $matches);
		}
		if($matched === false || $matched < 1){
			return [];
		}
		return $matches[0];
	}

	/**
	 * Replaces valid {@see TextFormat} ampersand tokens (`&a`, `&l`, `&g`, `&r`, etc.) with `§` codes so configs need
	 * no raw `§`.
	 */
	public static function normalizeAmpersands(string $text) : string{
		if(!str_contains($text, "&")){
			return $text;
		}
		return preg_replace_callback(
			'/&([0-9a-v])/i',
			static function(array $matches) : string{
				$candidate = TextFormat::ESCAPE . strtolower($matches[1]);
				if(TextColor::tryFrom($candidate) !== null || isset(TextFormat::FORMATS[$candidate]) || $candidate === TextFormat::RESET){
					return $candidate;
				}
				return $matches[0];
			},
			$text
		) ?? $text;
	}

	public static function normalizeLineEndings(string $text) : string{
		return str_contains($text, "\r") ? str_replace(["\r\n", "\r"], TextFormat::EOL, $text) : $text;
	}
}