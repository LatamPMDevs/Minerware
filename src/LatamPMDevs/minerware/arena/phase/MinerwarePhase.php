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

namespace LatamPMDevs\minerware\arena\phase;

use Closure;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\arena\phase\ArenaPhase;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\gameplay\Countdown;
use pocketmine\player\Player;

/**
 * A part of a match. They go in this order: {@see WaitingPhase}, {@see IntroPhase}, then {@see InbetweenPhase} and
 * {@see IngamePhase} once per microgame, and {@see EndingPhase}.
 */
interface MinerwarePhase extends ArenaPhase {

	/**
	 * The language key of the name admins see.
	 */
	public function getNameKey() : string;

	/**
	 * How long is left. In {@see IngamePhase}, it is the time of the microgame.
	 */
	public function getCountdown() : Countdown;

	/**
	 * Prepares what every player's scoreboard shows above the IP of the server, so what they share is computed once.
	 *
	 * @return ?Closure(Player) : list<string> null to show none
	 */
	public function createScoreboard() : ?Closure;
}