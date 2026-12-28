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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\gameplay;

use Closure;
use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\arena\ArenaPlayers;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\option\JoinOption;
use pocketmine\player\Player;
use WeakMap;
use function count;
use function mt_rand;
use function strtolower;

/**
 * What players want the match to have: one vote each for a map, a mode, a kit... Create one per arena, and call
 * {@see self::clear()} to vote again.
 *
 * @template T of JoinOption
 */
final class OptionVotes{

	/** @var WeakMap<Player, T> */
	private WeakMap $votes;

	/** @var Closure(int, int) : int */
	private readonly Closure $randomInt;

	/**
	 * @param ArenaPlayers             $players   who is in the arena: the votes of those who leave don't count
	 * @param ?Closure(int, int) : int $randomInt picks a number between two, both included, or null for a random one
	 */
	public function __construct(
		private readonly ArenaPlayers $players,
		?Closure $randomInt = null
	){
		$this->votes = new WeakMap();
		$this->randomInt = $randomInt ?? static fn(int $min, int $max) : int => mt_rand($min, $max);
		$players->getLeaveHooks()->add(fn(Player $player, bool $wasSpectator) => $this->removeVote($player));
	}

	/**
	 * It does nothing if they are no longer in the arena, for example because they left with the menu open.
	 *
	 * @param T $option
	 */
	public function setVote(Player $player, JoinOption $option) : void{
		if($this->players->contains($player)){
			$this->votes[$player] = $option;
		}
	}

	public function removeVote(Player $player) : void{
		unset($this->votes[$player]);
	}

	/**
	 * @return ?T
	 */
	public function getVote(Player $player) : ?JoinOption{
		return $this->votes[$player] ?? null;
	}

	/**
	 * @param T $option
	 */
	public function getVoteCount(JoinOption $option) : int{
		$name = strtolower($option->getName());
		$count = 0;

		foreach($this->votes as $voted){
			if(strtolower($voted->getName()) === $name){
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Returns the option with the most votes. A tie is broken at random, also when nobody voted.
	 *
	 * @param non-empty-list<T> $options those that can win
	 *
	 * @return T
	 */
	public function selectWinner(array $options) : JoinOption{
		if(count($options) === 0){
			throw new InvalidArgumentException("At least one option is required");
		}

		$bestCount = -1;
		$leaders = [];

		foreach($options as $option){
			$votes = $this->getVoteCount($option);
			if($votes > $bestCount){
				$bestCount = $votes;
				$leaders = [$option];
			}elseif($votes === $bestCount){
				$leaders[] = $option;
			}
		}

		return $leaders[($this->randomInt)(0, count($leaders) - 1)];
	}

	public function clear() : void{
		$this->votes = new WeakMap();
	}
}