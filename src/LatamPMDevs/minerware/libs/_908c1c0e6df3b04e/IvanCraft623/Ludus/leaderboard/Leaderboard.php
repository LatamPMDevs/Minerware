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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\leaderboard;

use Closure;
use pocketmine\entity\Skin;
use pocketmine\utils\ObjectSet;
use Ramsey\Uuid\UuidInterface;
use function count;

/**
 * The best players of something. It asks the game for them without blocking, and keeps the last ones it got.
 */
final class Leaderboard{

	public const DEFAULT_SIZE = 10;

	/** @var list<LeaderboardEntry> */
	private array $entries = [];

	private bool $loaded = false;

	private bool $fetching = false;

	private bool $refreshQueued = false;

	/** @var ObjectSet<Closure(self) : void> */
	private readonly ObjectSet $changeHooks;

	/** @var ObjectSet<Closure(UuidInterface, Skin) : void> */
	private readonly ObjectSet $skinChangeHooks;

	/**
	 * @param string                                                                   $name         tells it from the others of your game, and is saved with the entities that show it
	 * @param Closure(Closure(list<LeaderboardEntry>) : void, Closure() : void) : void $fetchEntries invokes $onSuccess or $onFailure asynchronously
	 */
	public function __construct(
		private readonly string $name,
		private readonly Closure $fetchEntries
	){
		$this->changeHooks = new ObjectSet();
		$this->skinChangeHooks = new ObjectSet();
	}

	public function getName() : string{
		return $this->name;
	}

	/**
	 * Asks for the entries again. If it is already waiting for them, it asks once more afterwards.
	 */
	public function refresh() : void{
		if($this->fetching){
			$this->refreshQueued = true;
			return;
		}

		$this->fetching = true;
		($this->fetchEntries)($this->onFetched(...), $this->onFailed(...));
	}

	/**
	 * @return list<LeaderboardEntry> best-ranked first
	 */
	public function getEntries() : array{
		return $this->entries;
	}

	/**
	 * @param int $rank 1-based rank
	 */
	public function getEntry(int $rank) : ?LeaderboardEntry{
		return $this->entries[$rank - 1] ?? null;
	}

	public function containsUuid(UuidInterface $uuid, ?int $maxRank = null) : bool{
		foreach($this->entries as $index => $entry){
			if($maxRank !== null && ($index + 1) > $maxRank){
				break;
			}
			if($entry->uuid->equals($uuid)){
				return true;
			}
		}

		return false;
	}

	/**
	 * @return list<UuidInterface>
	 */
	public function getUuids(?int $maxRank = null) : array{
		$uuids = [];

		foreach($this->entries as $index => $entry){
			if($maxRank !== null && ($index + 1) > $maxRank){
				break;
			}
			$uuids[] = $entry->uuid;
		}

		return $uuids;
	}

	public function isLoaded() : bool{
		return $this->loaded;
	}

	/**
	 * @return ObjectSet<Closure(self) : void>
	 */
	public function getChangeHooks() : ObjectSet{
		return $this->changeHooks;
	}

	/**
	 * Called when someone in the leaderboard connects or changes their skin.
	 *
	 * @return ObjectSet<Closure(UuidInterface, Skin) : void>
	 */
	public function getSkinChangeHooks() : ObjectSet{
		return $this->skinChangeHooks;
	}

	/**
	 * @internal used by {@see LeaderboardListener}
	 */
	public function notifySkinChange(UuidInterface $uuid, Skin $skin) : void{
		foreach($this->skinChangeHooks as $hook){
			$hook($uuid, $skin);
		}
	}

	/**
	 * @param list<LeaderboardEntry> $entries
	 */
	private function onFetched(array $entries) : void{
		$changed = !$this->loaded || !self::sameEntries($this->entries, $entries);

		if($changed){
			$this->entries = $entries;
		}
		$this->loaded = true;

		if($changed){
			foreach($this->changeHooks as $hook){
				$hook($this);
			}
		}

		$this->onSettled();
	}

	private function onFailed() : void{
		$this->onSettled();
	}

	private function onSettled() : void{
		$this->fetching = false;

		if($this->refreshQueued){
			$this->refreshQueued = false;
			$this->refresh();
		}
	}

	/**
	 * @param list<LeaderboardEntry> $a
	 * @param list<LeaderboardEntry> $b
	 */
	private static function sameEntries(array $a, array $b) : bool{
		if(count($a) !== count($b)){
			return false;
		}

		foreach($a as $index => $entry){
			if(!$entry->equals($b[$index])){
				return false;
			}
		}

		return true;
	}
}