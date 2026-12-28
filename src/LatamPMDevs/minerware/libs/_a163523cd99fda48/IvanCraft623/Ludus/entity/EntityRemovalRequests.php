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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\entity;

use Closure;
use pocketmine\entity\Entity;
use pocketmine\player\Player;
use WeakMap;
use function hrtime;

/**
 * Remembers who asked to remove an entity, such as an NPC or a leaderboard, so the next one they tap is removed.
 */
final class EntityRemovalRequests{

	public const TIMEOUT_SECONDS = 15; //to tap the entity

	/** @var WeakMap<Player, float> player => when the request expires, in seconds of the clock */
	private WeakMap $expirations;

	/** @var Closure() : float */
	private readonly Closure $clock;

	/**
	 * @param Closure(Player) : void $onRemove tells the player that it is gone
	 * @param ?Closure() : float     $clock    current time in seconds, or null for the real time
	 */
	public function __construct(private readonly Closure $onRemove, ?Closure $clock = null){
		$this->expirations = new WeakMap();
		$this->clock = $clock ?? static fn() : float => hrtime(true) / 1e9;
	}

	public function addRequest(Player $player) : void{
		$this->expirations[$player] = ($this->clock)() + self::TIMEOUT_SECONDS;
	}

	/**
	 * Call it first when a player taps an entity. If they asked to remove one, it removes it and returns true.
	 */
	public function handleTap(Player $player, Entity $entity) : bool{
		$expiration = $this->expirations[$player] ?? null;
		unset($this->expirations[$player]);
		if($expiration === null || ($this->clock)() > $expiration){
			return false;
		}

		$entity->flagForDespawn();
		($this->onRemove)($player);

		return true;
	}
}