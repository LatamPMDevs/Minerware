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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\join;

use Closure;
use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\option\JoinPreferences;
use pocketmine\player\Player;
use const PHP_INT_MAX;

/**
 * Who can play a game and how they are told about it. Everything but the result handler is optional.
 */
final class JoinSettings{

	public const DEFAULT_COOLDOWN_SECONDS = 1.0;
	public const DEFAULT_SEARCH_TIMEOUT_SECONDS = 10;

	private int $maxPartySize = PHP_INT_MAX;

	private float $cooldownSeconds = self::DEFAULT_COOLDOWN_SECONDS;

	private int $searchTimeoutSeconds = self::DEFAULT_SEARCH_TIMEOUT_SECONDS;

	private ?string $permission = null;

	private ?string $spectatePermission = null;

	/** @var ?Closure(Player) : ?list<Player> */
	private ?Closure $partyResolver = null;

	/** @var ?Closure(string) : (JoinPreferences|JoinRefusal) */
	private ?Closure $filterParser = null;

	/** @var ?Closure(list<Player>, JoinPreferences) : JoinPreferences */
	private ?Closure $preferencesPreparer = null;

	/**
	 * @param Closure(Player, JoinResult|JoinRefusal, float) : void $resultHandler tells the player how it went, with the seconds left of their cooldown
	 */
	public function __construct(
		private readonly Closure $resultHandler
	){
	}

	/**
	 * @return Closure(Player, JoinResult|JoinRefusal, float) : void
	 */
	public function getResultHandler() : Closure{
		return $this->resultHandler;
	}

	/**
	 * Limits how many players can join together. Without it, there is no limit.
	 *
	 * @return $this
	 */
	public function setMaxPartySize(int $maxPartySize) : self{
		if($maxPartySize < 1){
			throw new InvalidArgumentException("Max party size must be at least 1, got $maxPartySize");
		}

		$this->maxPartySize = $maxPartySize;

		return $this;
	}

	public function getMaxPartySize() : int{
		return $this->maxPartySize;
	}

	/**
	 * Changes how long a player waits between two attempts to join.
	 *
	 * @return $this
	 */
	public function setCooldownSeconds(float $cooldownSeconds) : self{
		if($cooldownSeconds < 0.0){
			throw new InvalidArgumentException("Cooldown seconds must be non-negative, got $cooldownSeconds");
		}

		$this->cooldownSeconds = $cooldownSeconds;

		return $this;
	}

	public function getCooldownSeconds() : float{
		return $this->cooldownSeconds;
	}

	/**
	 * Changes how long a player waits for a match before they are told {@see StandardRefusal::SEARCH_TIMED_OUT}, for example
	 * if groups wait in a queue. {@see JoinService::join()} can change it for one search.
	 *
	 * @return $this
	 */
	public function setSearchTimeoutSeconds(int $searchTimeoutSeconds) : self{
		if($searchTimeoutSeconds < 1){
			throw new InvalidArgumentException("Search timeout seconds must be at least 1, got $searchTimeoutSeconds");
		}

		$this->searchTimeoutSeconds = $searchTimeoutSeconds;

		return $this;
	}

	public function getSearchTimeoutSeconds() : int{
		return $this->searchTimeoutSeconds;
	}

	/**
	 * Requires a permission to join.
	 *
	 * @return $this
	 */
	public function setPermission(string $permission) : self{
		$this->permission = $permission;

		return $this;
	}

	public function getPermission() : ?string{
		return $this->permission;
	}

	/**
	 * Requires a permission to spectate.
	 *
	 * @return $this
	 */
	public function setSpectatePermission(string $spectatePermission) : self{
		$this->spectatePermission = $spectatePermission;

		return $this;
	}

	public function getSpectatePermission() : ?string{
		return $this->spectatePermission;
	}

	/**
	 * Tells who joins together with a player. Return their whole party, or null if they are in one but don't lead it, and then
	 * they get {@see StandardRefusal::NOT_PARTY_LEADER}. Without it, everyone joins alone.
	 *
	 * @param Closure(Player) : ?list<Player> $partyResolver
	 *
	 * @return $this
	 */
	public function setPartyResolver(Closure $partyResolver) : self{
		$this->partyResolver = $partyResolver;

		return $this;
	}

	/**
	 * @return ?Closure(Player) : ?list<Player>
	 */
	public function getPartyResolver() : ?Closure{
		return $this->partyResolver;
	}

	/**
	 * Turns what a sign, an NPC or a command asks for into preferences, or returns why it can't.
	 *
	 * @param Closure(string) : (JoinPreferences|JoinRefusal) $filterParser
	 *
	 * @return $this
	 */
	public function setFilterParser(Closure $filterParser) : self{
		$this->filterParser = $filterParser;

		return $this;
	}

	/**
	 * Returns what a sign, an NPC or a command asks for, or why it can't. No filter asks for nothing.
	 */
	public function parseFilter(?string $filter) : JoinPreferences|JoinRefusal{
		if($filter === null){
			return new JoinPreferences();
		}

		return $this->filterParser === null ? StandardRefusal::UNKNOWN_OPTION : ($this->filterParser)($filter);
	}

	/**
	 * Completes the preferences of a group before each search, for example with the settings of its players. When
	 * they play again on another server, it gets what it returned the last time.
	 *
	 * @param Closure(list<Player>, JoinPreferences) : JoinPreferences $preferencesPreparer
	 *
	 * @return $this
	 */
	public function setPreferencesPreparer(Closure $preferencesPreparer) : self{
		$this->preferencesPreparer = $preferencesPreparer;

		return $this;
	}

	/**
	 * @return ?Closure(list<Player>, JoinPreferences) : JoinPreferences
	 */
	public function getPreferencesPreparer() : ?Closure{
		return $this->preferencesPreparer;
	}
}