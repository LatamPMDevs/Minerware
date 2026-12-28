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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena\phase;

use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena\ArenaEventHandler;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena\ArenaListener;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\area\Area;

/**
 * What players can do during an {@see ArenaPhase}.
 *
 * {@see ArenaListener} cancels what is not allowed before any {@see ArenaEventHandler} sees it. For an exception, such as
 * a sumo ring in the waiting lobby, write a handler with the handleCancelled tag and call
 * {@see \pocketmine\event\CancellableTrait::uncancel()}.
 */
final readonly class PhasePolicy{

	/**
	 * @param bool  $allowBlockBreak    also trampling crops, and explosions breaking blocks
	 * @param bool  $allowBlockPlace    also emptying buckets, fire, paintings, spawn eggs, end crystals, writing signs, and what tools and bone meal do to blocks
	 * @param bool  $allowBlockInteract using blocks: chests, doors, buttons...
	 * @param bool  $allowPvp           hits and arrows, not the effects of splash potions
	 * @param bool  $allowInventoryEdit moving items, crafting and enchanting. Dropping them has its own permission
	 * @param bool  $allowBucketFill    taking water, lava or milk
	 * @param ?Area $playableArea       if set, block edits, block interactions and explosions outside it are rejected
	 */
	public function __construct(
		public bool $allowBlockBreak = false,
		public bool $allowBlockPlace = false,
		public bool $allowBlockInteract = false,
		public bool $allowPvp = false,
		public bool $allowDamage = false,
		public bool $allowHunger = false,
		public bool $allowItemDrop = false,
		public bool $allowItemPickup = false,
		public bool $allowInventoryEdit = false,
		public bool $allowBucketFill = false,
		public ?Area $playableArea = null
	){
	}

	/**
	 * Returns a policy that allows nothing, for example while waiting or when the match ends.
	 */
	public static function LOCKED() : self{
		/** @var ?self $locked */
		static $locked = null;
		return $locked ??= new self();
	}
}