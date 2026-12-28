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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join\network;

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\option\JoinProperties;
use Ramsey\Uuid\UuidInterface;

/**
 * How a match of another server is doing.
 */
final readonly class ArenaStatus{

	/**
	 * @param ?string             $code               what players write to enter it, or null if it has no code
	 * @param bool                $private            whether only those who know the code can enter
	 * @param list<UuidInterface> $returningPlayerIds those who disconnected and can come back, even if it is not joinable
	 */
	public function __construct(
		public UuidInterface $arenaId,
		public int $playerCount,
		public int $remainingSlots,
		public bool $joinable,
		public JoinProperties $properties,
		public ?string $code = null,
		public bool $private = false,
		public array $returningPlayerIds = []
	){
	}

	/**
	 * Whether a whole group was playing there, and is expected back.
	 *
	 * @param list<UuidInterface> $playerIds
	 */
	public function areReturning(array $playerIds) : bool{
		foreach($playerIds as $playerId){
			foreach($this->returningPlayerIds as $returningId){
				if($returningId->equals($playerId)){
					continue 2;
				}
			}
			return false;
		}

		return true;
	}
}