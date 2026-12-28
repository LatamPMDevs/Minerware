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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\join;

use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\option\JoinPreferences;
use pocketmine\player\Player;

/**
 * A group looking for a match. They all go to the same one, or none of them does.
 */
final readonly class JoinRequest{

	/** @var non-empty-list<Player> the initiator is the first one */
	public array $players;

	/**
	 * @param list<Player> $players who comes with the initiator, who doesn't need to be here
	 * @param ?string      $code    of the private match they want to enter
	 * @param bool         $private whether they want a new private match
	 */
	public function __construct(
		public Player $initiator,
		array $players = [],
		public JoinPreferences $preferences = new JoinPreferences(),
		public ?string $code = null,
		public bool $private = false
	){
		$unique = [$initiator];
		$seen = [$initiator->getId() => true];
		foreach($players as $player){
			if(!isset($seen[$player->getId()])){
				$seen[$player->getId()] = true;
				$unique[] = $player;
			}
		}
		$this->players = $unique;
	}
}