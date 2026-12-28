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

use function array_keys;
use function preg_match_all;
use function str_contains;
use function strtr;

/**
 * Validates language files, configs, and rendered strings against EnderStyle's tag set and surface readability rules.
 */
final class StyleLinter{

	/** @internal */
	public const TAG_PATTERN = '#</?[A-Za-z0-9_:-]*>#';

	private function __construct(){
	}

	public static function containsRawCodes(string $text) : bool{
		return Formatting::containsRawCodes($text);
	}

	/**
	 * Returns unique `<...>` / `</...>` tags in `$text` that are neither built-in {@see Tag}s, colour tags defined
	 * by the active theme's {@see ColorPalette}, nor valid inline `<color:...>` tags.
	 *
	 * @return list<string>
	 */
	public static function findUnknownTags(string $text, ?Style $style = null) : array{
		if(preg_match_all(self::TAG_PATTERN, $text, $matches) < 1){
			return [];
		}
		$theme = ($style ?? Style::getInstance())->getTheme();
		$unknown = [];
		foreach($matches[0] as $tag){
			if(!$theme->isKnownTag($tag)){
				$unknown[$tag] = true;
			}
		}
		return array_keys($unknown);
	}

	/**
	 * Checks `$text` on `$surface` (using `$style` or {@see Style::getInstance()}) and returns any unique formatting
	 * codes (from raw `§`, theme tags, or inline `<color:...>` tags) that fall below the contrast threshold.
	 *
	 * @return list<string>
	 */
	public static function findUnreadableCodes(
		string $text,
		Surface $surface,
		?Style $style = null,
		?float $minContrast = null
	) : array{
		$theme = ($style ?? Style::getInstance())->getTheme();
		$threshold = $minContrast ?? $theme->minContrastRatio;
		$rendered = strtr($text, $theme->getTagTable($surface));

		$bad = [];
		foreach(Formatting::extractCodes($rendered) as $code){
			if(!$surface->isReadableCode($code, $threshold)){
				$bad[$code] = true;
			}
		}
		if(str_contains($text, "<color:") && preg_match_all(self::TAG_PATTERN, $text, $matches) > 0){
			foreach($matches[0] as $tag){
				$inline = TextColor::tryFromInlineTag($tag);
				if($inline !== null && !$inline->isReadableOn($surface, $threshold)){
					$bad[$inline->value] = true;
				}
			}
		}
		return array_keys($bad);
	}

	/**
	 * Whether `$text` is non-empty and consists solely of formatting tags (no visible text, `<brand>`, or raw `§` codes).
	 */
	public static function isTagOnly(string $text, ?Style $style = null) : bool{
		if($text === "" || Formatting::containsRawCodes($text)){
			return false;
		}
		$theme = ($style ?? Style::getInstance())->getTheme();
		$table = [];
		foreach(Tag::cases() as $tag){
			if($tag->isFormattingOnly()){
				$table[$tag->value] = "";
			}
		}
		foreach($theme->dark->colors->getTagNames() as $name){
			$table["<$name>"] = "";
		}
		foreach(TextColor::cases() as $color){
			$table[$color->getInlineTag()] = "";
		}
		return strtr($text, $table) === "";
	}
}