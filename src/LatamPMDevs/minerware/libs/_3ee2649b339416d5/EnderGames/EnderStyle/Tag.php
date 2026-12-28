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

/**
 * Core semantic and formatting tags guaranteed by every {@see Theme}.
 */
enum Tag : string{

	case BRAND = "<brand>";
	case DIM = "<dim>";
	case VALUE = "<val>";
	case OK = "<ok>";
	case ERROR = "<err>";
	case WARNING = "<warn>";
	case BOLD = "<b>";
	case ITALIC = "<i>";
	case OBFUSCATED = "<obf>";
	case RESET = "</>";

	/**
	 * Whether this tag produces zero visible characters when stripped (every tag except {@see self::BRAND}).
	 */
	public function isFormattingOnly() : bool{
		return $this !== self::BRAND;
	}
}