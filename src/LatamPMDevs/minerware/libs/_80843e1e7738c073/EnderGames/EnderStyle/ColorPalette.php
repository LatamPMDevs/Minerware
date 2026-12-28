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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\EnderGames\EnderStyle;

use function array_keys;
use function preg_match;
use function sprintf;

/**
 * Extensible named colour tags assigned to one {@see Surface} (for games, NPCs, leaderboards, and scoreboards).
 */
final class ColorPalette{

	private const NAME_PATTERN = '/^[a-z][a-z0-9_-]*$/';

	private static ?self $empty = null;

	private static ?self $defaultDark = null;

	private static ?self $defaultLight = null;

	/** @var array<string, TextColor> */
	private readonly array $colors;

	/**
	 * @param array<string, TextColor> $colors
	 * @throws InvalidThemeException
	 */
	public function __construct(array $colors = []){
		foreach($colors as $name => $color){
			if(preg_match(self::NAME_PATTERN, $name) !== 1){
				throw InvalidThemeException::at("colors.$name", "tag name must match [a-z][a-z0-9_-]*");
			}
			if(Tag::tryFrom("<$name>") !== null){
				throw InvalidThemeException::at("colors.$name", "tag name collides with built-in tag '<$name>'");
			}
		}
		$this->colors = $colors;
	}

	public static function EMPTY() : self{
		return self::$empty ??= new self();
	}

	public static function DEFAULT_DARK() : self{
		return self::$defaultDark ??= new self([
			"white" => TextColor::WHITE,
			"gray" => TextColor::GRAY,
			"dgray" => TextColor::GRAY,
			"blue" => TextColor::BLUE,
			"green" => TextColor::GREEN,
			"aqua" => TextColor::AQUA,
			"red" => TextColor::RED,
			"yellow" => TextColor::YELLOW,
			"gold" => TextColor::GOLD,
			"purple" => TextColor::DARK_PURPLE,
			"pink" => TextColor::LIGHT_PURPLE,
		]);
	}

	public static function DEFAULT_LIGHT() : self{
		return self::$defaultLight ??= new self([
			"white" => TextColor::BLACK,
			"gray" => TextColor::DARK_GRAY,
			"dgray" => TextColor::DARK_GRAY,
			"blue" => TextColor::DARK_BLUE,
			"green" => TextColor::DARK_GREEN,
			"aqua" => TextColor::DARK_BLUE,
			"red" => TextColor::DARK_RED,
			"yellow" => TextColor::DARK_RED,
			"gold" => TextColor::DARK_RED,
			"purple" => TextColor::DARK_PURPLE,
			"pink" => TextColor::DARK_PURPLE,
		]);
	}

	public function with(string $name, TextColor $color) : self{
		$colors = $this->colors;
		$colors[$name] = $color;
		return new self($colors);
	}

	public function without(string $name) : self{
		if(!isset($this->colors[$name])){
			return $this;
		}
		$colors = $this->colors;
		unset($colors[$name]);
		return new self($colors);
	}

	public function has(string $name) : bool{
		return isset($this->colors[$name]);
	}

	public function get(string $name) : ?TextColor{
		return $this->colors[$name] ?? null;
	}

	/**
	 * @return array<string, TextColor>
	 */
	public function all() : array{
		return $this->colors;
	}

	/**
	 * @return list<string>
	 */
	public function getTagNames() : array{
		return array_keys($this->colors);
	}

	/**
	 * @throws InvalidThemeException
	 */
	public function validateFor(
		Surface $surface,
		string $path = "colors",
		float $minContrast = Surface::DEFAULT_MIN_CONTRAST
	) : void{
		foreach($this->colors as $name => $color){
			$ratio = $surface->getContrastRatio($color);
			if($ratio < $minContrast){
				throw InvalidThemeException::at(
					"$path.$name",
					sprintf(
						"colour '%s' (%s) has contrast ratio %.2f on %s surface (minimum %.2f)",
						$color->getCanonicalName(),
						$color->value,
						$ratio,
						$surface->name,
						$minContrast
					)
				);
			}
		}
	}
}