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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\arena;

use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\arena\phase\ArenaPhase;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\option\JoinProperties;
use pocketmine\player\Player;
use pocketmine\world\World;
use Ramsey\Uuid\UuidInterface;

/**
 * A match of a minigame. {@see BaseArena} has most of it done.
 */
interface Arena{

	public function getUniqueId() : UuidInterface;

	/**
	 * What players write to enter this match, or null if it has no code.
	 */
	public function getCode() : ?string;

	/**
	 * Whether only those who know the code can enter. Nobody else is sent here, and signs and NPCs don't count it.
	 */
	public function isPrivate() : bool;

	/**
	 * Whether anyone can come to watch. {@see self::addSpectator()} can still refuse.
	 */
	public function isSpectatable() : bool;

	/**
	 * Who is in this arena. Always return the same object.
	 */
	public function getPlayers() : ArenaPlayers;

	/**
	 * The phase it is in, and what happens to it. Always return the same object.
	 *
	 * @return ArenaLifecycle<covariant ArenaPhase>
	 */
	public function getLifecycle() : ArenaLifecycle;

	/**
	 * The current phase of {@see self::getLifecycle()}.
	 */
	public function getPhase() : ArenaPhase;

	/**
	 * How many can play at the same time. `PHP_INT_MAX` means there is no limit.
	 */
	public function getMaxPlayers() : int;

	/**
	 * Returns the places left. Those of {@see ArenaPlayers::getHeldPlaces()} are taken, but {@see self::addPlayer()} lets in
	 * whoever they are kept for.
	 */
	public function getRemainingSlots() : int;

	/**
	 * Active game world, or null if it is not decided yet, for example while players vote for a map.
	 */
	public function getWorld() : ?World;

	/**
	 * Whether a world belongs to this arena, such as its map or its waiting lobby. A player who teleports to any
	 * other world leaves the arena.
	 */
	public function isArenaWorld(World $world) : bool;

	/**
	 * Whether the match is still letting players in. It does not say if there are places left.
	 */
	public function isJoinable() : bool;

	/**
	 * What players can ask for that this match has, such as its map or its mode. Leave out whatever is not decided yet.
	 */
	public function getJoinProperties() : JoinProperties;

	/**
	 * Adds a player to this arena as an active participant. Those for whom {@see HeldPlaces::isReturning()} can enter even if it
	 * is no longer joinable.
	 */
	public function addPlayer(Player $player) : bool;

	/**
	 * Adds a player to this arena as a spectator.
	 */
	public function addSpectator(Player $player) : bool;

	/**
	 * Removes a player or spectator from this arena and returns them to the lobby if still online.
	 */
	public function removePlayer(Player $player) : void;

	/**
	 * Removes a player or spectator who is already going somewhere else, without teleporting them.
	 */
	public function removePlayerWithoutTeleport(Player $player) : void;

	/**
	 * Handler of the events of the whole match, called before the one of the current phase. Always return the same object.
	 */
	public function getEventHandler() : ?ArenaEventHandler;

	/**
	 * Ends the arena, with {@see ArenaLifecycle::close()}. It does nothing if it is already closing.
	 */
	public function close() : void;
}