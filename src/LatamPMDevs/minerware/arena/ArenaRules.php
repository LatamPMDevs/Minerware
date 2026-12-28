<?php

/*
 *  ███╗   ███╗██╗███╗   ██╗███████╗██████╗ ██╗    ██╗ █████╗ ██████╗ ███████╗
 *  ████╗ ████║██║████╗  ██║██╔════╝██╔══██╗██║    ██║██╔══██╗██╔══██╗██╔════╝
 *  ██╔████╔██║██║██╔██╗ ██║█████╗  ██████╔╝██║ █╗ ██║███████║██████╔╝█████╗
 *  ██║╚██╔╝██║██║██║╚██╗██║██╔══╝  ██╔══██╗██║███╗██║██╔══██║██╔══██╗██╔══╝
 *  ██║ ╚═╝ ██║██║██║ ╚████║███████╗██║  ██║╚███╔███╔╝██║  ██║██║  ██║███████╗
 *  ╚═╝     ╚═╝╚═╝╚═╝  ╚═══╝╚══════╝╚═╝  ╚═╝ ╚══╝╚══╝ ╚═╝  ╚═╝╚═╝  ╚═╝╚══════╝
 *
 * A game written in PHP for PocketMine-MP software.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author LatamPMDevs
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\arena;

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\gameplay\rule\IntRule;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\gameplay\rule\RuleSet;
use LatamPMDevs\minerware\Settings;

/**
 * What an admin can change in one arena before its game starts: the config gives the defaults.
 */
final class ArenaRules extends RuleSet {

	private const KEY_MICROGAMES = "microgames";
	public const KEY_STARTING_TIME = "starting-time"; //also in config.yml
	public const KEY_MIN_PLAYERS = "min-players"; //also in config.yml

	public const MIN_STARTING_TIME_SECONDS = 5;
	public const MAX_STARTING_TIME_SECONDS = 300;

	/** How many normal microgames are played before the boss game. */
	public readonly IntRule $microgameCount;

	public readonly IntRule $startingTimeSeconds;

	public readonly IntRule $minPlayers;

	public function __construct(Settings $settings, int $maxMicrogames) {
		$this->microgameCount = $this->registerRule(new IntRule(self::KEY_MICROGAMES, $maxMicrogames, 1, $maxMicrogames));
		$this->startingTimeSeconds = $this->registerRule(new IntRule(
			self::KEY_STARTING_TIME,
			$settings->getStartingTimeSeconds(),
			self::MIN_STARTING_TIME_SECONDS,
			self::MAX_STARTING_TIME_SECONDS,
			step: 5
		));
		$this->minPlayers = $this->registerRule(new IntRule(self::KEY_MIN_PLAYERS, $settings->getMinPlayers(), Arena::MIN_PLAYERS, Arena::MAX_PLAYERS));
	}
}