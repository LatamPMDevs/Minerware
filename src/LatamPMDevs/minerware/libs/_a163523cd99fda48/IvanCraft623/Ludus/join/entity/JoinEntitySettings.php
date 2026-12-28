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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\entity;

use Closure;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\JoinAvailability;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\JoinAvailabilityProvider;
use pocketmine\entity\Entity;
use pocketmine\player\Player;

/**
 * What a {@see JoinEntity} shows and does. One instance can be shared by every join entity of a plugin.
 */
final readonly class JoinEntitySettings{

	/**
	 * @param Closure(Player, Entity&JoinEntity) : void            $onUse         called when a player hits or taps the entity. What it does is up to you
	 * @param Closure(?Player, JoinAvailability, ?string) : string $formatNameTag returns the nametag for an optional viewer
	 */
	public function __construct(
		public JoinAvailabilityProvider $availabilityProvider,
		public Closure $onUse,
		public Closure $formatNameTag
	){
	}
}