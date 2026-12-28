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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\gameplay\team;

use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\arena\ArenaPlayers;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\arena\HeldPlaces;
use pocketmine\player\Player;
use Ramsey\Uuid\Uuid;
use function array_filter;
use function array_keys;
use function array_merge;
use function array_splice;
use function array_values;
use function count;
use function min;
use function usort;

/**
 * Manages the teams of a match, keeping parties together. Whoever leaves the arena leaves their team, once
 * the arena and its phase have been told, but a player who becomes a spectator stays in it, and those with
 * {@see HeldPlaces::holdForReturn()} have theirs when they are back. Create one per arena, and call {@see self::clear()} to make the teams again.
 */
final class TeamManager{

	/** @var array<string, Team> team ID => team */
	private array $teams = [];

	/** @var array<int, Team> player entity ID => team */
	private array $teamsByPlayerId = [];

	/** @var array<string, Team> player UUID bytes => the team of those who left and can come back */
	private array $returningTeams = [];

	/**
	 * @param ArenaPlayers $players who is in the arena
	 * @param list<Team>   $teams
	 */
	public function __construct(private readonly ArenaPlayers $players, array $teams = []){
		$players->getJoinHooks()->add(function(Player $player, bool $isSpectator) : void{
			if(!$isSpectator){
				$this->giveTeamBack($player);
			}
		});
		$players->getPostLeaveHooks()->add($this->handleLeave(...));

		foreach($teams as $team){
			$this->registerTeam($team);
		}
	}

	public function registerTeam(Team $team) : self{
		$id = $team->getId();
		if(isset($this->teams[$id])){
			throw new InvalidArgumentException("Duplicate team '$id'");
		}

		$this->teams[$id] = $team;

		return $this;
	}

	public function getTeam(string $id) : ?Team{
		return $this->teams[$id] ?? null;
	}

	/**
	 * @return array<string, Team>
	 */
	public function getTeams() : array{
		return $this->teams;
	}

	public function getTeamByPlayer(Player $player) : ?Team{
		return $this->teamsByPlayerId[$player->getId()] ?? $this->getReturningTeams()[$player->getUniqueId()->getBytes()] ?? null;
	}

	private function handleLeave(Player $player, bool $wasSpectator) : void{
		$team = $this->teamsByPlayerId[$player->getId()] ?? null;
		if($team !== null && $this->players->getHeldPlaces()->isReturning($player->getUniqueId())){
			$this->returningTeams[$player->getUniqueId()->getBytes()] = $team;
		}

		$this->removeFromTeam($player);
	}

	private function giveTeamBack(Player $player) : void{
		$key = $player->getUniqueId()->getBytes();
		$team = $this->returningTeams[$key] ?? null;

		unset($this->returningTeams[$key]);
		if($team !== null && $this->players->getHeldPlaces()->getPlace($player->getUniqueId())?->isReturn === true){
			$this->setTeam($player, $team);
		}
	}

	/**
	 * Forgets those whose place has expired.
	 *
	 * @return array<string, Team> player UUID bytes => team
	 */
	private function getReturningTeams() : array{
		foreach($this->returningTeams as $playerId => $team){
			if($this->players->getHeldPlaces()->getPlace(Uuid::fromBytes((string) $playerId))?->isReturn !== true){
				unset($this->returningTeams[$playerId]);
			}
		}

		return $this->returningTeams;
	}

	/**
	 * Returns the places left in a team. Those who can come back still have theirs.
	 */
	public function getRemainingSlots(Team $team) : int{
		return $team->getMaxPlayers() - count($team->getMembers()) - count(array_keys($this->getReturningTeams(), $team, true));
	}

	/**
	 * Whether a team is still in the game: someone is playing, respawning or can come back.
	 */
	public function isAlive(Team $team) : bool{
		foreach($team->getMembers() as $member){
			// Whoever is leaving is still a member, and their place may be held already.
			if($this->players->isActivePlayer($member) || $this->players->getHeldPlaces()->isReturning($member->getUniqueId())){
				return true;
			}
		}

		return count(array_keys($this->getReturningTeams(), $team, true)) !== 0;
	}

	/**
	 * Whether two players are in the same team. Those who have none are not teammates.
	 */
	public function areTeammates(Player $player, Player $other) : bool{
		$team = $this->getTeamByPlayer($player);

		return $team !== null && $team === $this->getTeamByPlayer($other);
	}

	/**
	 * Returns those in a team who are still playing. To know which teams are left, use {@see self::isAlive()}.
	 *
	 * @return list<Player>
	 */
	public function getActiveMembers(Team $team) : array{
		return array_values(array_filter($team->getMembers(), $this->players->isActivePlayer(...)));
	}

	/**
	 * Puts a player in a team and takes them out of the one they had.
	 *
	 * @return bool false if the team is full or they are no longer in the arena, and then nothing changes
	 */
	public function setTeam(Player $player, Team $team) : bool{
		if(!isset($this->teams[$team->getId()])){
			throw new InvalidArgumentException("Team '{$team->getId()}' is not registered");
		}

		$current = $this->teamsByPlayerId[$player->getId()] ?? null;
		if($current === $team){
			return true;
		}
		if(!$this->players->contains($player) || $this->getRemainingSlots($team) <= 0){
			return false;
		}

		$current?->removeMember($player);
		$team->addMember($player);
		$this->teamsByPlayerId[$player->getId()] = $team;

		return true;
	}

	/**
	 * Takes a player out of their team. It happens by itself when they leave the arena.
	 */
	public function removeFromTeam(Player $player) : void{
		$id = $player->getId();
		$team = $this->teamsByPlayerId[$id] ?? null;
		if($team === null){
			return;
		}

		$team->removeMember($player);
		unset($this->teamsByPlayerId[$id]);
	}

	/**
	 * Gives a team to everyone who has none, trying to keep each group together and the teams balanced. A group goes to the
	 * team one of them already has or to the smallest one. If it fits in none, it is split between as few as possible.
	 *
	 * @param list<non-empty-list<Player>> $groups
	 *
	 * @return list<Player> players that could not fit in any team
	 */
	public function assignGroups(array $groups) : array{
		$sorted = $groups;
		$overflow = [];

		// Place larger parties first so they have the best chance of staying together.
		usort($sorted, static fn(array $a, array $b) : int => count($b) <=> count($a));

		foreach($sorted as $group){
			$waiting = array_values(array_filter($group, fn(Player $player) : bool => $this->getTeamByPlayer($player) === null));

			while(count($waiting) !== 0){
				$team = $this->findTeamForGroup($group, count($waiting));
				if($team === null){
					$overflow = array_merge($overflow, $waiting);
					break;
				}

				foreach(array_splice($waiting, 0, $this->getRemainingSlots($team)) as $player){
					if(!$this->setTeam($player, $team)){
						$overflow[] = $player;
					}
				}
			}
		}

		return $overflow;
	}

	/**
	 * Takes everyone out of their teams. The teams stay registered.
	 */
	public function clear() : void{
		foreach($this->teams as $team){
			$team->clear();
		}

		$this->teamsByPlayerId = [];
		$this->returningTeams = [];
	}

	/**
	 * Returns the best team for some players of a group, or null if all of them are full. It may not have room for everyone.
	 *
	 * @param non-empty-list<Player> $group
	 */
	private function findTeamForGroup(array $group, int $size) : ?Team{
		$best = null;
		$bestRank = null;

		foreach($this->teams as $team){
			$slots = $this->getRemainingSlots($team);
			if($slots <= 0){
				continue;
			}

			$friends = count(array_filter($group, $team->hasMember(...)));
			$rank = [min($slots, $size), $friends, -count($team->getMembers())];
			if($bestRank === null || $rank > $bestRank){
				$best = $team;
				$bestRank = $rank;
			}
		}

		return $best;
	}
}