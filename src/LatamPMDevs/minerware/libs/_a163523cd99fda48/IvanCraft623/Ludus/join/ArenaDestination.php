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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join;

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\arena\Arena;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\arena\ArenaManager;
use pocketmine\player\Player;
use Ramsey\Uuid\UuidInterface;
use function array_filter;
use function array_map;
use function array_values;
use function count;

/**
 * A match of this server. Players leave the match they are in to enter it.
 */
final readonly class ArenaDestination implements JoinDestination{

	/**
	 * @param ArenaManager<covariant Arena> $arenaManager
	 */
	public function __construct(
		private ArenaManager $arenaManager,
		private Arena $arena
	){
	}

	public function send(array $players) : JoinResult|JoinRefusal{
		$arenaPlayers = $this->arena->getPlayers();
		$newcomers = array_filter($players, static fn(Player $player) : bool => !$arenaPlayers->isParticipant($player));
		if(count($newcomers) === 0){
			return JoinResult::ALREADY_IN_ARENA;
		}

		$heldPlaces = $arenaPlayers->getHeldPlaces();
		$returning = array_filter($newcomers, static fn(Player $player) : bool => $heldPlaces->isReturning($player->getUniqueId()));
		if(!$this->arena->isJoinable() && count($returning) !== count($newcomers)){
			return StandardRefusal::ARENA_NOT_JOINABLE;
		}

		$held = array_filter($newcomers, static fn(Player $player) : bool => $heldPlaces->isHeld($player->getUniqueId()));
		if($this->arena->getRemainingSlots() + count($held) < count($newcomers)){
			return StandardRefusal::ARENA_FULL;
		}

		$previousGroups = $arenaPlayers->getGroups();
		if(count($players) > 1){
			$arenaPlayers->addGroup($players);
		}
		if($this->addPlayers($newcomers, $players)){
			return JoinResult::JOINED;
		}

		$arenaPlayers->removeFromGroup($newcomers);
		foreach($previousGroups as $group){
			$arenaPlayers->addGroup($group);
		}

		return StandardRefusal::ERROR;
	}

	/**
	 * @param non-empty-array<Player> $players
	 * @param list<Player>            $group   all those who play together, also if they are already inside
	 *
	 * @return bool false if one of them could not enter, and then none stays
	 */
	private function addPlayers(array $players, array $group) : bool{
		/** @var list<Player> $added */
		$added = [];
		/** @var array<int, true> $leftArena entity IDs of those who were in another match: whoever sends them takes care of them */
		$leftArena = [];

		foreach($players as $player){
			$previousArena = $this->arenaManager->getArenaByPlayer($player);
			if($previousArena !== null){
				$previousArena->removePlayerWithoutTeleport($player);
				$leftArena[$player->getId()] = true;
			}
			if($previousArena === $this->arena && count($group) > 1){
				$this->arena->getPlayers()->addGroup($group); // they were watching it, and leaving took them out of their group
			}
			if(!$this->arena->addPlayer($player)){
				foreach($added as $rollback){
					if(isset($leftArena[$rollback->getId()])){
						$this->arena->removePlayerWithoutTeleport($rollback);
					}else{
						$this->arena->removePlayer($rollback);
					}
				}
				$playerIds = array_values(array_map(static fn(Player $player) : UuidInterface => $player->getUniqueId(), $players));
				$this->arena->getPlayers()->getHeldPlaces()->releasePlaces($playerIds);

				return false;
			}
			$added[] = $player;
		}

		return true;
	}
}