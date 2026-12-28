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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join;

use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;

/**
 * Lets in the players who arrive from another server, and ends the searches of those who disconnect or have waited too long.
 */
final class JoinListener implements Listener{

	private const EXPIRE_PERIOD_TICKS = 5;

	/**
	 * @param bool $findMatch whether everyone who connects to this server goes to a match, even if no place is held for them
	 */
	public function __construct(
		private readonly PluginBase $plugin,
		private readonly JoinService $joinService,
		private readonly bool $findMatch = false
	){
	}

	/**
	 * Starts listening. Call it once, when the plugin is enabled.
	 */
	public function enable() : void{
		$this->joinService->setHandlesArrivals(true);
		$this->plugin->getServer()->getPluginManager()->registerEvents($this, $this->plugin);
		$this->plugin->getScheduler()->scheduleRepeatingTask(new ClosureTask($this->joinService->expireSearches(...)), self::EXPIRE_PERIOD_TICKS);
	}

	public function onPlayerJoin(PlayerJoinEvent $event) : void{
		$this->joinService->handleArrival($event->getPlayer(), $this->findMatch);
	}

	/**
	 * @priority MONITOR
	 */
	public function onPlayerQuit(PlayerQuitEvent $event) : void{
		$this->joinService->handleQuit($event->getPlayer());
	}
}