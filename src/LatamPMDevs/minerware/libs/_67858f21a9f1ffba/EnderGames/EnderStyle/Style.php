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

use pocketmine\utils\SingletonTrait;
use pocketmine\utils\TextFormat;
use function count;
use function is_string;
use function sprintf;
use function str_contains;
use function str_replace;
use function strtr;

/**
 * Immutable text renderer bound to a {@see Theme}, with precomputed tag tables, single-pass untrusted placeholder
 * substitution, and a process-wide singleton via {@see Style::getInstance()}.
 */
final class Style{
	use SingletonTrait{
		reset as private;
	}

	private static ?self $default = null;

	/** @var array<string, string> */
	private readonly array $darkTable;

	/** @var array<string, string> */
	private readonly array $lightTable;

	/** @var array<string, TextColor> */
	private readonly array $unreadableDarkColorTags;

	/** @var array<string, TextColor> */
	private readonly array $unreadableLightColorTags;

	/** @var array<string, string> */
	private readonly array $stripTable;

	private readonly string $chatPrefix;

	public function __construct(
		private readonly Theme $theme,
		private readonly ?\Logger $logger = null
	){
		$darkTable = $theme->getTagTable(Surface::DARK);
		$lightTable = $theme->getTagTable(Surface::LIGHT);
		$unreadableDark = [];
		$unreadableLight = [];

		foreach(TextColor::cases() as $color){
			$tag = $color->getInlineTag();
			if($color->isReadableOn(Surface::DARK, $theme->minContrastRatio)){
				$darkTable[$tag] = $color->value;
			}else{
				$darkTable[$tag] = $theme->dark->tones->plain->value;
				$unreadableDark[$tag] = $color;
			}
			if($color->isReadableOn(Surface::LIGHT, $theme->minContrastRatio)){
				$lightTable[$tag] = $color->value;
			}else{
				$lightTable[$tag] = $theme->light->tones->plain->value;
				$unreadableLight[$tag] = $color;
			}
		}

		$this->darkTable = $darkTable;
		$this->lightTable = $lightTable;
		$this->unreadableDarkColorTags = $unreadableDark;
		$this->unreadableLightColorTags = $unreadableLight;
		$this->stripTable = $theme->getStripTable();
		$this->chatPrefix = strtr($theme->chatPrefix, $this->darkTable);
	}

	private static function make() : self{
		return self::DEFAULT();
	}

	public static function DEFAULT() : self{
		return self::$default ??= new self(Theme::DEFAULT());
	}

	public function getTheme() : Theme{
		return $this->theme;
	}

	/**
	 * Expands EnderStyle tags for a surface and substitutes any `$values` afterwards with raw `§` codes stripped, so
	 * neither tags nor formatting codes inside user values can be interpreted. Unreadable inline `<color:...>` tags
	 * fall back to the surface's plain colour and log a warning when a {@see \Logger} is provided.
	 *
	 * @param array<string, string|int|float> $values placeholder => untrusted plain value
	 */
	public function render(string $text, Surface $surface, array $values = []) : string{
		[$table, $unreadable] = match($surface){
			Surface::DARK => [$this->darkTable, $this->unreadableDarkColorTags],
			Surface::LIGHT => [$this->lightTable, $this->unreadableLightColorTags],
		};

		if($this->logger !== null && str_contains($text, "<color:")){
			foreach($unreadable as $tag => $color){
				if(str_contains($text, $tag)){
					$this->logger->warning(sprintf(
						"Inline colour tag '%s' (%s) has contrast ratio %.2f on %s surface (minimum %.2f); falling back to surface plain colour",
						$tag,
						$color->value,
						$surface->getContrastRatio($color),
						$surface->name,
						$this->theme->minContrastRatio
					));
				}
			}
		}

		$rendered = strtr($text, $table);
		if(count($values) === 0){
			return $rendered;
		}
		return strtr($rendered, self::sanitizeValues($values));
	}

	/**
	 * A chat message: the configured theme prefix and rendered text on {@see Surface::DARK}. The prefix is only on the
	 * first line.
	 *
	 * @param array<string, string|int|float> $values placeholder => untrusted plain value
	 */
	public function chat(string $text, array $values = []) : string{
		return $this->chatPrefix . $this->render($text, Surface::DARK, $values);
	}

	/**
	 * An item name: reset first, so the client does not draw it in italics.
	 *
	 * @param array<string, string|int|float> $values placeholder => untrusted plain value
	 */
	public function itemName(string $text, array $values = []) : string{
		return TextFormat::RESET . $this->render($text, Surface::DARK, $values);
	}

	/**
	 * An entity name tag on {@see Surface::DARK}. Every line except the last ends with a reset so formatting never
	 * bleeds across line breaks.
	 *
	 * @param array<string, string|int|float> $values placeholder => untrusted plain value
	 */
	public function nameTag(string $text, array $values = []) : string{
		$normalized = Formatting::normalizeLineEndings($this->render($text, Surface::DARK, $values));
		return str_replace(TextFormat::EOL, TextFormat::RESET . TextFormat::EOL, $normalized);
	}

	/**
	 * Removes EnderStyle tags (replacing `<brand>` with the theme's brand name), while leaving raw `§` codes intact.
	 */
	public function stripTags(string $text) : string{
		return strtr($text, $this->stripTable);
	}

	/**
	 * Converts tagged or formatted text into plain text (no tags, no `§` codes) for Discord, logs, or form titles,
	 * substituting any `$values` safely in a single pass.
	 *
	 * @param array<string, string|int|float> $values placeholder => untrusted plain value
	 */
	public function plain(string $text, array $values = []) : string{
		$plain = Formatting::stripCodes($this->stripTags($text));
		if(count($values) === 0){
			return $plain;
		}
		return strtr($plain, self::sanitizeValues($values));
	}

	/**
	 * @param array<string, string|int|float> $values
	 * @return array<string, string>
	 */
	private static function sanitizeValues(array $values) : array{
		$safe = [];
		foreach($values as $placeholder => $value){
			$safe[$placeholder] = is_string($value) ? Formatting::stripCodes($value) : (string) $value;
		}
		return $safe;
	}
}