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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\gameplay\team;

use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\world\SpawnPoint;
use pocketmine\player\Player;
use function count;

/**
 * A team of a match.
 */
final class Team{

	/** @var array<int, Player> entity ID => player */
	private array $members = [];

	/**
	 * @param non-empty-string $id
	 * @param string           $displayName for your messages, like the colour. Leave them out if your game translates its teams
	 */
	public function __construct(
		private readonly string $id,
		private readonly int $maxPlayers,
		private readonly string $displayName = "",
		private readonly string $colorPrefix = "",
		private readonly ?SpawnPoint $spawn = null
	){
		if($id === ""){
			throw new InvalidArgumentException("Team ID must not be empty");
		}
		if($maxPlayers < 1){
			throw new InvalidArgumentException("Team max players must be >= 1, got $maxPlayers");
		}
	}

	/**
	 * @return non-empty-string
	 */
	public function getId() : string{
		return $this->id;
	}

	public function getDisplayName() : string{
		return $this->displayName;
	}

	public function getColorPrefix() : string{
		return $this->colorPrefix;
	}

	public function getMaxPlayers() : int{
		return $this->maxPlayers;
	}

	public function getSpawn() : ?SpawnPoint{
		return $this->spawn;
	}

	/**
	 * @internal use {@see TeamManager::setTeam()}
	 */
	public function addMember(Player $player) : bool{
		$id = $player->getId();
		if(isset($this->members[$id])){
			return true;
		}
		if(count($this->members) >= $this->maxPlayers){
			return false;
		}

		$this->members[$id] = $player;

		return true;
	}

	/**
	 * @internal use {@see TeamManager::removeFromTeam()}
	 */
	public function removeMember(Player $player) : bool{
		$id = $player->getId();
		if(!isset($this->members[$id])){
			return false;
		}

		unset($this->members[$id]);

		return true;
	}

	public function hasMember(Player $player) : bool{
		return isset($this->members[$player->getId()]);
	}

	/**
	 * @return array<int, Player> keyed by entity ID
	 */
	public function getMembers() : array{
		return $this->members;
	}

	/**
	 * @internal use {@see TeamManager::clear()}
	 */
	public function clear() : void{
		$this->members = [];
	}
}