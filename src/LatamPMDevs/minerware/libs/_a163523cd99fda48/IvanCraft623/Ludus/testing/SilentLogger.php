<?php

/*
 *  _               _
 * | |             | |
 * | |    _   _  __| |_   _ ___
 * | |   | | | |/ _` | | | / __|
 * | |___| |_| | (_| | |_| \__ \
 * |______\__,_|\__,_|\__,_|___/
 *
 * A composable PocketMine-MP virion for building minigames.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author IvanCraft623
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\testing;

use DateTimeZone;
use pocketmine\utils\MainLogger;

/**
 * Says nothing, so the output of the tests is only about the tests.
 */
final class SilentLogger extends MainLogger{

	public function __construct(){
		parent::__construct(null, false, "Test", new DateTimeZone("UTC"));
	}

	protected function send(string $message, string $level, string $prefix, string $color) : void{
	}
}