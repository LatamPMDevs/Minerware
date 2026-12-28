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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\leaderboard;

use pocketmine\entity\Skin;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerChangeSkinEvent;
use pocketmine\event\player\PlayerJoinEvent;
use Ramsey\Uuid\UuidInterface;

/**
 * Tells each {@see Leaderboard} when someone in it connects or changes their skin.
 *
 * @internal used by {@see LeaderboardManager}
 */
final class LeaderboardListener implements Listener{

	/** @var list<Leaderboard> */
	private array $leaderboards = [];

	public function addLeaderboard(Leaderboard $leaderboard) : void{
		$this->leaderboards[] = $leaderboard;
	}

	/**
	 * @priority MONITOR
	 */
	public function onPlayerJoin(PlayerJoinEvent $event) : void{
		$player = $event->getPlayer();
		$this->notifySkinChange($player->getUniqueId(), $player->getSkin());
	}

	/**
	 * @priority MONITOR
	 */
	public function onPlayerChangeSkin(PlayerChangeSkinEvent $event) : void{
		$this->notifySkinChange($event->getPlayer()->getUniqueId(), $event->getNewSkin());
	}

	private function notifySkinChange(UuidInterface $uuid, Skin $skin) : void{
		foreach($this->leaderboards as $leaderboard){
			if($leaderboard->containsUuid($uuid)){
				$leaderboard->notifySkinChange($uuid, $skin);
			}
		}
	}
}