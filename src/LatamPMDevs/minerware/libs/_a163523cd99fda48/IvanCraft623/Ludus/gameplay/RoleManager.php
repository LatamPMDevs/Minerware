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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\gameplay;

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\arena\ArenaPlayers;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\arena\HeldPlaces;
use pocketmine\player\Player;
use Ramsey\Uuid\UuidInterface;
use UnitEnum;
use function array_filter;
use function array_values;

/**
 * Who has which role. A role is a case of an enum of yours.
 *
 * Whoever leaves the arena loses theirs, once the arena and its phase have been told, unless their place is kept with
 * {@see HeldPlaces::holdForReturn()}. Whoever becomes a spectator still has it. Create one per arena.
 *
 * @template TRole of UnitEnum
 */
final class RoleManager{

	/** @var array<string, TRole> player UUID bytes => role, so whoever comes back still has theirs */
	private array $roles = [];

	/** @var array<string, UuidInterface> UUID bytes => UUID of those who left and can come back */
	private array $returningPlayerIds = [];

	public function __construct(private readonly ArenaPlayers $players){
		$players->getJoinHooks()->add(fn(Player $player, bool $isSpectator) => $this->handleJoin($player));
		$players->getPostLeaveHooks()->add(fn(Player $player, bool $wasSpectator) => $this->handleLeave($player));
		$players->getHeldPlaces()->getChangeHooks()->add($this->forgetWhoeverIsNotReturning(...));
	}

	/**
	 * Whoever is back keeps their role, whatever happens to the place they had.
	 */
	private function handleJoin(Player $player) : void{
		unset($this->returningPlayerIds[$player->getUniqueId()->getBytes()]);
	}

	private function handleLeave(Player $player) : void{
		$playerId = $player->getUniqueId();
		if($this->players->getHeldPlaces()->isReturning($playerId)){
			$this->returningPlayerIds[$playerId->getBytes()] = $playerId;
		}else{
			unset($this->returningPlayerIds[$playerId->getBytes()]);
			$this->removeRole($player);
		}
	}

	private function forgetWhoeverIsNotReturning() : void{
		foreach($this->returningPlayerIds as $key => $playerId){
			if($this->players->getHeldPlaces()->getPlace($playerId)?->isReturn !== true){
				unset($this->returningPlayerIds[$key], $this->roles[$key]);
			}
		}
	}

	/**
	 * @param TRole $role
	 */
	public function setRole(Player $player, UnitEnum $role) : void{
		$this->roles[$player->getUniqueId()->getBytes()] = $role;
	}

	/**
	 * @return ?TRole
	 */
	public function getRole(Player $player) : ?UnitEnum{
		return $this->roles[$player->getUniqueId()->getBytes()] ?? null;
	}

	public function removeRole(Player $player) : void{
		unset($this->roles[$player->getUniqueId()->getBytes()]);
	}

	/**
	 * Takes the role of everyone, also of those who left and can come back.
	 */
	public function clear() : void{
		$this->roles = [];
		$this->returningPlayerIds = [];
	}

	/**
	 * @param TRole $role
	 *
	 * @return list<Player> everyone in the arena with the role, also those who are out of the game
	 */
	public function getPlayersWithRole(UnitEnum $role) : array{
		return $this->filterByRole($this->players->getAll(), $role);
	}

	/**
	 * @param TRole $role
	 *
	 * @return list<Player> those with the role who are still playing
	 */
	public function getActivePlayersWithRole(UnitEnum $role) : array{
		return $this->filterByRole($this->players->getActivePlayers(), $role);
	}

	/**
	 * @param array<Player> $players
	 * @param TRole         $role
	 *
	 * @return list<Player>
	 */
	private function filterByRole(array $players, UnitEnum $role) : array{
		return array_values(array_filter($players, fn(Player $player) => $this->getRole($player) === $role));
	}
}