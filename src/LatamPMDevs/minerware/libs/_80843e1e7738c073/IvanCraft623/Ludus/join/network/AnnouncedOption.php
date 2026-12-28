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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join\network;

use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\option\JoinOption;

/**
 * An option of a game that is on another server. A lobby can ask for it without having the game.
 */
final readonly class AnnouncedOption implements JoinOption{

	public function __construct(
		private string $typeId,
		private string $name
	){
	}

	public function getTypeId() : string{
		return $this->typeId;
	}

	public function getName() : string{
		return $this->name;
	}
}