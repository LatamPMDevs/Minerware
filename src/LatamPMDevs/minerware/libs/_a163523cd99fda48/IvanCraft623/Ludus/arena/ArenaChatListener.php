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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\arena;

use pocketmine\command\CommandSender;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerChatEvent;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use function array_filter;
use function str_starts_with;
use function strlen;
use function substr;
use function trim;

/**
 * Gives each arena its own chat: players only read those who are in the same arena, or those who are in none if they aren't
 * either. It only takes away recipients, so those that another plugin removed don't come back.
 */
final class ArenaChatListener implements Listener{

	/**
	 * @param ArenaManager<covariant Arena> $arenaManager
	 * @param ?string                       $everyonePrefix what a message starts with to reach the whole server, or null if none can
	 */
	public function __construct(
		private readonly PluginBase $plugin,
		private readonly ArenaManager $arenaManager,
		private readonly ?string $everyonePrefix = null
	){
	}

	/**
	 * Starts listening. Call it once, when the plugin is enabled.
	 */
	public function enable() : void{
		$this->plugin->getServer()->getPluginManager()->registerEvents($this, $this->plugin);
	}

	/**
	 * @priority LOWEST
	 */
	public function removeOutsiders(PlayerChatEvent $event) : void{
		if($this->findMessageForEveryone($event->getMessage()) !== null){
			return;
		}

		$arena = $this->arenaManager->getArenaByPlayer($event->getPlayer());

		$event->setRecipients(array_filter(
			$event->getRecipients(),
			fn(CommandSender $recipient) : bool => !$recipient instanceof Player // the console reads everything
				|| $this->arenaManager->getArenaByPlayer($recipient) === $arena
		));
	}

	/**
	 * After the listeners of every game have seen the prefix, and before other plugins change the message.
	 *
	 * @priority LOW
	 */
	public function removePrefix(PlayerChatEvent $event) : void{
		$message = $this->findMessageForEveryone($event->getMessage());
		if($message !== null){
			$event->setMessage($message);
		}
	}

	/**
	 * Returns the message without its prefix, or null if it isn't for everyone.
	 */
	private function findMessageForEveryone(string $message) : ?string{
		if($this->everyonePrefix === null || !str_starts_with($message, $this->everyonePrefix)){
			return null;
		}

		$rest = trim(substr($message, strlen($this->everyonePrefix)));

		return $rest === "" ? null : $rest;
	}
}