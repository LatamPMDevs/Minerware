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

/**
 * Thrown when a {@see Theme} violates formatting, tag, or surface readability invariants.
 */
final class InvalidThemeException extends \InvalidArgumentException{

	public function __construct(
		string $reason,
		public readonly string $path = "",
		int $code = 0,
		?\Throwable $previous = null
	){
		parent::__construct($path === "" ? $reason : "$path: $reason", $code, $previous);
	}

	public static function at(string $path, string $reason) : self{
		return new self($reason, $path);
	}
}