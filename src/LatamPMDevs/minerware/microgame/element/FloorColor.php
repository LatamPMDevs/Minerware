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

namespace LatamPMDevs\minerware\microgame\element;

use LatamPMDevs\minerware\libs\_70410cd6346d758d\EnderGames\EnderStyle\TextColor;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\block\Wool;
use function array_rand;

/**
 * The colors of the floor.
 */
enum FloorColor {
	case LIGHT_BLUE;
	case LIME;
	case MAGENTA;
	case ORANGE;
	case PINK;
	case YELLOW;

	public static function choose() : self {
		return self::cases()[array_rand(self::cases())];
	}

	public function getWool() : Wool {
		return VanillaBlocks::WOOL()->setColor(match ($this) {
			self::LIGHT_BLUE => DyeColor::LIGHT_BLUE,
			self::LIME => DyeColor::LIME,
			self::MAGENTA => DyeColor::MAGENTA,
			self::ORANGE => DyeColor::ORANGE,
			self::PINK => DyeColor::PINK,
			self::YELLOW => DyeColor::YELLOW
		});
	}

	public function getNameKey() : string {
		return match ($this) {
			self::LIGHT_BLUE => TranslationKeys::TEXT_COLOR_LIGHT_BLUE,
			self::LIME => TranslationKeys::TEXT_COLOR_LIME,
			self::MAGENTA => TranslationKeys::TEXT_COLOR_MAGENTA,
			self::ORANGE => TranslationKeys::TEXT_COLOR_ORANGE,
			self::PINK => TranslationKeys::TEXT_COLOR_PINK,
			self::YELLOW => TranslationKeys::TEXT_COLOR_YELLOW
		};
	}

	/**
	 * The tag for its name, which no theme changes: it has to look like the wool.
	 */
	public function getStyleTag() : string {
		return (match ($this) {
			self::LIGHT_BLUE => TextColor::AQUA,
			self::LIME => TextColor::GREEN,
			self::MAGENTA => TextColor::DARK_PURPLE,
			self::ORANGE => TextColor::GOLD,
			self::PINK => TextColor::LIGHT_PURPLE,
			self::YELLOW => TextColor::YELLOW
		})->getInlineTag();
	}
}