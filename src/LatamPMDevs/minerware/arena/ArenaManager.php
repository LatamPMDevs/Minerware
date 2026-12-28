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

use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\arena\ArenaManager as LudusArenaManager;
use LatamPMDevs\minerware\event\MatchEndEvent;
use LatamPMDevs\minerware\event\MatchStartEvent;
use LatamPMDevs\minerware\event\PlayerJoinArenaEvent;
use LatamPMDevs\minerware\event\PlayerLeaveArenaEvent;
use pocketmine\player\Player;
use pocketmine\utils\SingletonTrait;

/**
 * The running arenas. What happens in them is told to every plugin through the events.
 *
 * @extends LudusArenaManager<Arena>
 */
final class ArenaManager extends LudusArenaManager {
	use SingletonTrait;

	public function __construct() {
		parent::__construct();
		$this->getArenaPlayerJoinHooks()->add(static fn (Arena $arena, Player $player) => (new PlayerJoinArenaEvent($arena, $player))->call());
		$this->getArenaPlayerLeaveHooks()->add(static fn (Arena $arena, Player $player) => (new PlayerLeaveArenaEvent($arena, $player))->call());
		$this->getMatchStartHooks()->add(static fn (Arena $arena, array $participants) => (new MatchStartEvent($arena, $participants))->call());
		$this->getMatchEndHooks()->add(static function (Arena $arena, array $winners, array $participants, int $durationSeconds) : void {
			(new MatchEndEvent($arena, $winners, $participants, $durationSeconds))->call();
		});
	}
}