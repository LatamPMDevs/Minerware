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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network\message;

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\JoinRefusal;
use Ramsey\Uuid\UuidInterface;

/**
 * A server says whether it holds the places of a {@see PlaceRequest}.
 */
final readonly class PlaceResponse implements Message{

	/**
	 * @param ?UuidInterface $arenaId where the places are, or null if it can't take them
	 * @param ?JoinRefusal   $refusal why it can't
	 */
	private function __construct(
		public UuidInterface $requestId,
		public ?UuidInterface $arenaId,
		public ?JoinRefusal $refusal
	){
	}

	public static function held(UuidInterface $requestId, UuidInterface $arenaId) : self{
		return new self($requestId, $arenaId, null);
	}

	public static function refused(UuidInterface $requestId, JoinRefusal $refusal) : self{
		return new self($requestId, null, $refusal);
	}
}