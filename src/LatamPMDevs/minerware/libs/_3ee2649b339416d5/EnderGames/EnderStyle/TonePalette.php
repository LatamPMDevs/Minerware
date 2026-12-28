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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\EnderGames\EnderStyle;

use function sprintf;

/**
 * Semantic tone colours assigned to one {@see Surface}.
 */
final class TonePalette{

	private static ?self $defaultDark = null;

	private static ?self $defaultLight = null;

	public function __construct(
		public readonly TextColor $plain,
		public readonly TextColor $dim,
		public readonly TextColor $value,
		public readonly TextColor $ok,
		public readonly TextColor $error,
		public readonly TextColor $warning
	){
	}

	public static function DEFAULT_DARK() : self{
		return self::$defaultDark ??= new self(
			plain: TextColor::WHITE,
			dim: TextColor::GRAY,
			value: TextColor::AQUA,
			ok: TextColor::GREEN,
			error: TextColor::RED,
			warning: TextColor::GOLD
		);
	}

	public static function DEFAULT_LIGHT() : self{
		return self::$defaultLight ??= new self(
			plain: TextColor::BLACK,
			dim: TextColor::DARK_GRAY,
			value: TextColor::DARK_BLUE,
			ok: TextColor::DARK_GREEN,
			error: TextColor::DARK_RED,
			warning: TextColor::DARK_RED
		);
	}

	public function with(
		?TextColor $plain = null,
		?TextColor $dim = null,
		?TextColor $value = null,
		?TextColor $ok = null,
		?TextColor $error = null,
		?TextColor $warning = null
	) : self{
		return new self(
			plain: $plain ?? $this->plain,
			dim: $dim ?? $this->dim,
			value: $value ?? $this->value,
			ok: $ok ?? $this->ok,
			error: $error ?? $this->error,
			warning: $warning ?? $this->warning
		);
	}

	/**
	 * @throws InvalidThemeException
	 */
	public function validateFor(
		Surface $surface,
		string $path = "tones",
		float $minContrast = Surface::DEFAULT_MIN_CONTRAST
	) : void{
		foreach([
			"plain" => $this->plain,
			"dim" => $this->dim,
			"value" => $this->value,
			"ok" => $this->ok,
			"error" => $this->error,
			"warning" => $this->warning,
		] as $slot => $color){
			$ratio = $surface->getContrastRatio($color);
			if($ratio < $minContrast){
				throw InvalidThemeException::at(
					"$path.$slot",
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