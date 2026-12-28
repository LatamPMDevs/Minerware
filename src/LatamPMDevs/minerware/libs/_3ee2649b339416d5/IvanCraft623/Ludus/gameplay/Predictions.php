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

use Closure;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\arena\ArenaPlayers;
use pocketmine\player\Player;
use UnitEnum;
use function array_filter;
use function array_values;

/**
 * Who the ones watching think will win. The outcomes are an enum of yours.
 *
 * @template TOutcome of UnitEnum
 */
final class Predictions{

	/** @var array<int, TOutcome> player ID => outcome */
	private array $outcomes = [];

	/**
	 * @param ArenaPlayers    $players who is in the arena
	 * @param Closure(): bool $isOpen  whether it is a good moment to predict, for example not when it is about to end
	 */
	public function __construct(private readonly ArenaPlayers $players, private readonly Closure $isOpen){
		$players->getLeaveHooks()->add(function(Player $player, bool $wasSpectator) : void{
			unset($this->outcomes[$player->getId()]);
		});
	}

	/**
	 * Only whoever watches can: a player who is still in the game decides how it ends.
	 */
	public function canPredict(Player $player) : bool{
		return $this->players->isSpectator($player) && ($this->isOpen)();
	}

	/**
	 * @param TOutcome $outcome
	 *
	 * @return bool whether they could predict
	 */
	public function setPrediction(Player $player, UnitEnum $outcome) : bool{
		if(!$this->canPredict($player)){
			return false;
		}

		$this->outcomes[$player->getId()] = $outcome;

		return true;
	}

	/**
	 * @return ?TOutcome
	 */
	public function getPrediction(Player $player) : ?UnitEnum{
		return $this->outcomes[$player->getId()] ?? null;
	}

	/**
	 * @param TOutcome $outcome
	 *
	 * @return list<Player> those who predicted the outcome
	 */
	public function getPredictors(UnitEnum $outcome) : array{
		return array_values(array_filter($this->players->getAll(), fn(Player $player) => $this->getPrediction($player) === $outcome));
	}

	/**
	 * Forgets them all, for example when a new round starts.
	 */
	public function clear() : void{
		$this->outcomes = [];
	}
}