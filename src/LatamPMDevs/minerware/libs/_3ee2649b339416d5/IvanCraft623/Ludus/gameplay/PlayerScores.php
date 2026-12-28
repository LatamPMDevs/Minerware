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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\gameplay;

use InvalidArgumentException;
use pocketmine\player\Player;
use function array_intersect_key;
use function array_slice;
use function arsort;
use function count;
use function krsort;

/**
 * A number for each player, such as their points or kills, and who has the most. Remove whoever leaves. If they come
 * back after a disconnect, they start again from 0.
 */
final class PlayerScores{

	/** @var array<int, int> player entity ID => score */
	private array $scores = [];

	/**
	 * Returns 0 if the player has none.
	 */
	public function getScore(Player $player) : int{
		return $this->scores[$player->getId()] ?? 0;
	}

	public function setScore(Player $player, int $score) : self{
		$this->scores[$player->getId()] = $score;
		return $this;
	}

	public function addScore(Player $player, int $amount = 1) : self{
		return $this->setScore($player, $this->getScore($player) + $amount);
	}

	public function removePlayer(Player $player) : void{
		unset($this->scores[$player->getId()]);
	}

	/**
	 * @return array<int, int> player entity ID => score, the highest first
	 */
	public function getOrderedScores() : array{
		$scores = $this->scores;

		arsort($scores);

		return $scores;
	}

	/**
	 * Returns who has the best scores. Players with the same score share a place, and the next one is not skipped: with
	 * 9, 9 and 5 points there are two firsts and a second.
	 *
	 * @param array<int, Player> $players   those to compare, by entity ID. Whoever was never given a score is left out
	 * @param int                $maxPlaces how many different scores to return
	 *
	 * @return array<int, non-empty-array<int, Player>> place, from 1 => players by entity ID
	 */
	public function getPlaces(array $players, int $maxPlaces) : array{
		if($maxPlaces < 1){
			throw new InvalidArgumentException("There must be at least one place, got $maxPlaces");
		}

		$playersByScore = [];
		$places = [];

		foreach(array_intersect_key($this->scores, $players) as $id => $score){
			$playersByScore[$score][$id] = $players[$id];
		}
		krsort($playersByScore);

		foreach(array_slice($playersByScore, 0, $maxPlaces) as $placed){
			$places[count($places) + 1] = $placed;
		}

		return $places;
	}
}