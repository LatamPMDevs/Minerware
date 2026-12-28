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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\sign;

use Closure;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\JoinAvailability;
use pocketmine\player\Player;

/**
 * What join signs show and do.
 */
final readonly class JoinSignSettings{

	/**
	 * @param non-empty-string                                  $marker         first line of a join sign, e.g. "[spleef]"
	 * @param Closure(JoinAvailability) : array{string, string} $formatLines    returns the third and fourth lines
	 * @param Closure(Player, ?string) : mixed                  $onUse          called when a player taps a sign, with what its second line asks for. `JoinService::joinWithFilter()` fits
	 * @param ?Closure(Player) : void                           $onNoPermission called when a player can't create or remove a sign
	 */
	public function __construct(
		public string $marker,
		public string $createPermission,
		public string $removePermission,
		public Closure $formatLines,
		public Closure $onUse,
		public ?Closure $onNoPermission = null
	){
	}
}