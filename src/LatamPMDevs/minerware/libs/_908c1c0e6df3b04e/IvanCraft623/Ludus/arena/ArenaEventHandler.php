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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena;

use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena\phase\ArenaPhase;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\player\Player;

/**
 * Listens to the events of one arena. Return one from {@see Arena::getEventHandler()} for the whole match, or from
 * {@see ArenaPhase::getEventHandler()} for a single phase.
 *
 * Write methods as in a PocketMine-MP {@see \pocketmine\event\Listener}: public, with the event as the only parameter,
 * and with its priority and handleCancelled tags if needed. They work for any event, also those of other plugins, but
 * only run for this arena. The {@see ArenaListener} finds and registers them.
 *
 * An event that the policy of the phase does not allow is already cancelled, so it only arrives with handleCancelled.
 * InventoryTransactionEvent is cancelled at HIGH instead, after the inventory menus.
 *
 * Avoid PlayerMoveEvent if you can: PocketMine-MP skips it for the whole server unless something listens to it.
 */
abstract class ArenaEventHandler{

	/**
	 * Called every time a player or spectator takes damage from the void, even if it is cancelled, so you can bring them back.
	 * Cancel the event if they should not be hurt. Spectators and those who are respawning never are.
	 */
	public function onPlayerFallIntoVoid(EntityDamageEvent $event, Player $player) : void{
	}

	/**
	 * Called when damage is about to kill an active player. They die normally unless you cancel the event,
	 * for example to respawn them or to make them a spectator. If the handler of the arena does, the one of the phase is
	 * not called.
	 *
	 * @param ?Player $killer the active player who dealt the damage, including with an arrow
	 */
	public function onPlayerDeath(EntityDamageEvent $event, Player $victim, ?Player $killer) : void{
	}
}