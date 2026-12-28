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

use LatamPMDevs\minerware\libs\_3ee2649b339416d5\EnderGames\EnderStyle\SurfacePalette;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\EnderGames\EnderStyle\Tag;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\EnderGames\EnderStyle\TextColor;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\EnderGames\EnderStyle\Theme;
use pocketmine\utils\TextFormat;

/**
 * How the texts of Minerware look, unless another plugin gives them its own style with {@see Messenger::setTheme()}.
 */
final class MinerwareTheme {

	private const BRAND_NAME = "Minerware";
	private const MIN_CONTRAST_RATIO = 2.8; //low enough for the dark gray names of the scoreboard

	private function __construct() {
	}

	public static function create() : Theme {
		$dark = SurfacePalette::DEFAULT_DARK();

		return Theme::DEFAULT()->with(
			brandName: self::BRAND_NAME,
			chatPrefix: Tag::BRAND->value . " » ",
			dark: $dark->with(
				brand: TextFormat::BOLD . TextColor::GOLD->value . self::BRAND_NAME,
				tones: $dark->tones->with(value: TextColor::GOLD, warning: TextColor::YELLOW),
				colors: $dark->colors->with("dgray", TextColor::DARK_GRAY)
			),
			light: SurfacePalette::DEFAULT_LIGHT()->with(brand: TextFormat::BOLD . TextColor::BLACK->value . self::BRAND_NAME),
			minContrastRatio: self::MIN_CONTRAST_RATIO
		);
	}
}