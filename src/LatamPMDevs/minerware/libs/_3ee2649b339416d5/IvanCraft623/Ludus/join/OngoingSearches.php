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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join;

use pocketmine\player\Player;
use WeakMap;
use function spl_object_id;

/**
 * Who is waiting for a match. If a server has several {@see JoinService}, for example a lobby with one for each game, give
 * them the same one with {@see JoinService::setSearches()}, so nobody waits for two games at once.
 */
final class OngoingSearches{

	/** @var WeakMap<Player, OngoingSearch> */
	private WeakMap $searches;

	public function __construct(){
		$this->searches = new WeakMap();
	}

	/**
	 * @internal used by {@see JoinService}
	 */
	public function getSearch(Player $player) : ?OngoingSearch{
		return $this->searches[$player] ?? null;
	}

	/**
	 * Returns every search once, no matter how many players wait for it.
	 *
	 * @internal used by {@see JoinService}
	 *
	 * @return array<int, OngoingSearch>
	 */
	public function getAll() : array{
		$searches = [];

		foreach($this->searches as $search){
			$searches[spl_object_id($search)] = $search;
		}

		return $searches;
	}

	/**
	 * @internal used by {@see JoinService}
	 */
	public function addSearch(OngoingSearch $search) : void{
		foreach($search->request->players as $player){
			$this->searches[$player] = $search;
		}
	}

	/**
	 * @internal used by {@see JoinService}
	 */
	public function removeSearch(OngoingSearch $search) : void{
		foreach($search->request->players as $player){
			unset($this->searches[$player]);
		}
	}
}