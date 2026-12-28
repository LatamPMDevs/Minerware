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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network;

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\JoinRefusal;

/**
 * A refusal of another server that this one doesn't know, because it belongs to a game or to a newer version.
 */
final readonly class UnknownRefusal implements JoinRefusal{

	public function __construct(private string $id){
	}

	public function getId() : string{
		return $this->id;
	}
}