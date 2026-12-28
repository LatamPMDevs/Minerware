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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message;

use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\JoinRefusal;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\ServerAddress;
use Ramsey\Uuid\UuidInterface;

/**
 * The service says where a group goes, or why they can't: the answer to {@see MatchSearch}.
 */
final readonly class SearchResult implements Message{

	/**
	 * @param ?ServerAddress $server  null if they can't go anywhere
	 * @param ?UuidInterface $arenaId the match, so those who are already on its server don't connect again
	 * @param ?JoinRefusal   $refusal why they can't
	 */
	private function __construct(
		public UuidInterface $searchId,
		public ?ServerAddress $server,
		public ?UuidInterface $arenaId,
		public ?JoinRefusal $refusal
	){
	}

	public static function found(UuidInterface $searchId, ServerAddress $server, UuidInterface $arenaId) : self{
		return new self($searchId, $server, $arenaId, null);
	}

	public static function refused(UuidInterface $searchId, JoinRefusal $refusal) : self{
		return new self($searchId, null, null, $refusal);
	}
}