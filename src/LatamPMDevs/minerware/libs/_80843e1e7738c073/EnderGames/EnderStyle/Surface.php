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

use pocketmine\color\Color;
use pocketmine\utils\TextFormat;
use function max;
use function min;

/**
 * Where a text is shown. The client draws form buttons on a light background and everything else
 * (chat, boss bar, item names, disconnect screens, form text) on a dark background, so each needs its own contrast.
 */
enum Surface{

	/**
	 * Default minimum WCAG 2.1 contrast ratio (AA level for large text and UI components).
	 */
	public const DEFAULT_MIN_CONTRAST = 3.0;

	/**
	 * W3C WCAG 2.1 contrast-ratio flare/glare offset.
	 * @see https://www.w3.org/TR/WCAG21/#dfn-contrast-ratio
	 */
	private const CONTRAST_OFFSET = 0.05;

	/**
	 * W3C WCAG 2.1 / ITU-R BT.709 sRGB relative luminance weights (red, green, blue).
	 * @see https://www.w3.org/TR/WCAG21/#dfn-relative-luminance
	 */
	private const LUMA_RED = 0.2126;
	private const LUMA_GREEN = 0.7152;
	private const LUMA_BLUE = 0.0722;

	/**
	 * IEC 61966-2-1 sRGB inverse companding (gamma expansion) constants for WCAG 2.1 relative luminance.
	 * @see https://www.w3.org/TR/WCAG21/#dfn-relative-luminance
	 */
	private const SRGB_LINEAR_THRESHOLD = 0.04045;
	private const SRGB_LINEAR_DIVISOR = 12.92;
	private const SRGB_GAMMA_OFFSET = 0.055;
	private const SRGB_GAMMA_DIVISOR = 1.055;
	private const SRGB_GAMMA_EXPONENT = 2.4;

	/**
	 * Chat, boss bar, inventory menus, item names, the disconnect screen, the text of a form.
	 */
	case DARK;

	/**
	 * Form buttons only. The text of a form is drawn on a dark background, so it is {@see self::DARK}.
	 */
	case LIGHT;

	public function getBackgroundColor() : Color{
		/** @var ?Color $dark */
		static $dark = null;
		/** @var ?Color $light */
		static $light = null;

		return match($this){
			self::DARK => $dark ??= new Color(0x00, 0x00, 0x00),
			self::LIGHT => $light ??= new Color(0xff, 0xff, 0xff),
		};
	}

	/**
	 * Computes the WCAG 2.1 contrast ratio in `[1.0, 21.0]` between `$color` (alpha-composited if translucent) and
	 * this surface's background.
	 */
	public function getContrastRatio(TextColor|Color $color) : float{
		$fg = $color instanceof TextColor ? $color->getRgbValue() : $color;
		$bg = $this->getBackgroundColor();

		if($fg->getA() < 0xff){
			$alpha = $fg->getA() / 255.0;
			$invAlpha = 1.0 - $alpha;
			$r = $fg->getR() * $alpha + $bg->getR() * $invAlpha;
			$g = $fg->getG() * $alpha + $bg->getG() * $invAlpha;
			$b = $fg->getB() * $alpha + $bg->getB() * $invAlpha;
		}else{
			$r = (float) $fg->getR();
			$g = (float) $fg->getG();
			$b = (float) $fg->getB();
		}

		$fgLum = self::relativeLuminance($r, $g, $b);
		$bgLum = self::relativeLuminance((float) $bg->getR(), (float) $bg->getG(), (float) $bg->getB());

		return (max($fgLum, $bgLum) + self::CONTRAST_OFFSET) / (min($fgLum, $bgLum) + self::CONTRAST_OFFSET);
	}

	public function isReadableColor(TextColor|Color $color, float $minContrast = self::DEFAULT_MIN_CONTRAST) : bool{
		return $this->getContrastRatio($color) >= $minContrast;
	}

	/**
	 * @return list<TextColor>
	 */
	public function getReadableColors(float $minContrast = self::DEFAULT_MIN_CONTRAST) : array{
		$colors = [];
		foreach(TextColor::cases() as $color){
			if($this->isReadableColor($color, $minContrast)){
				$colors[] = $color;
			}
		}
		return $colors;
	}

	/**
	 * @return list<string>
	 */
	public function getReadableCodes(float $minContrast = self::DEFAULT_MIN_CONTRAST) : array{
		$codes = [];
		foreach($this->getReadableColors($minContrast) as $color){
			$codes[] = $color->value;
		}
		foreach(TextFormat::FORMATS as $format){
			$codes[] = $format;
		}
		$codes[] = TextFormat::RESET;
		return $codes;
	}

	public function isReadableCode(string $code, float $minContrast = self::DEFAULT_MIN_CONTRAST) : bool{
		if($code === TextFormat::RESET || isset(TextFormat::FORMATS[$code])){
			return true;
		}
		return TextColor::tryFrom($code)?->isReadableOn($this, $minContrast) ?? false;
	}

	private static function relativeLuminance(float $r, float $g, float $b) : float{
		return self::LUMA_RED * self::linearizeChannel($r)
			+ self::LUMA_GREEN * self::linearizeChannel($g)
			+ self::LUMA_BLUE * self::linearizeChannel($b);
	}

	private static function linearizeChannel(float $channel) : float{
		$normalized = $channel / 255.0;
		return $normalized <= self::SRGB_LINEAR_THRESHOLD
			? $normalized / self::SRGB_LINEAR_DIVISOR
			: (($normalized + self::SRGB_GAMMA_OFFSET) / self::SRGB_GAMMA_DIVISOR) ** self::SRGB_GAMMA_EXPONENT;
	}
}