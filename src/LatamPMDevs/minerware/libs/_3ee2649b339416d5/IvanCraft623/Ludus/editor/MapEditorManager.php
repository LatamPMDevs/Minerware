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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\editor;

use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerChatEvent;
use pocketmine\event\player\PlayerDropItemEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;

/**
 * Opens and closes the {@see MapEditorSession}s of a plugin, and sends them the events of their players.
 */
final class MapEditorManager implements Listener{

	/** @var array<int, MapEditorSession> player entity ID => active session */
	private array $sessionsByPlayerId = [];

	public function __construct(private readonly PluginBase $plugin){
	}

	/**
	 * Starts listening. Call it once, when the plugin is enabled.
	 */
	public function enable() : void{
		$this->plugin->getServer()->getPluginManager()->registerEvents($this, $this->plugin);
	}

	/**
	 * Closes every editor. Call it when the plugin is disabled.
	 */
	public function disable() : void{
		foreach($this->sessionsByPlayerId as $session){
			$session->close();
		}
	}

	/**
	 * Opens an editor for its player, and closes the one they had.
	 *
	 * @return ?MapEditorRefusal why it could not, or null if it is open
	 */
	public function openSession(MapEditorSession $session) : ?MapEditorRefusal{
		$playerId = $session->getPlayer()->getId();
		if($session->getWorld() === $this->plugin->getServer()->getWorldManager()->getDefaultWorld()){
			return MapEditorRefusal::DEFAULT_WORLD;
		}
		foreach($this->sessionsByPlayerId as $other){
			if($other->getWorld() === $session->getWorld()){
				return MapEditorRefusal::ALREADY_EDITED;
			}
		}

		$this->closeSession($session->getPlayer());

		$this->sessionsByPlayerId[$playerId] = $session;
		$session->getCloseHooks()->add(function() use ($playerId) : void{
			unset($this->sessionsByPlayerId[$playerId]);
		});

		$refusal = $session->open();
		if($refusal !== null){
			unset($this->sessionsByPlayerId[$playerId]);
		}

		return $refusal;
	}

	public function getSession(Player $player) : ?MapEditorSession{
		return $this->sessionsByPlayerId[$player->getId()] ?? null;
	}

	/**
	 * Closes the editor of a player.
	 *
	 * @return bool false if they had none
	 */
	public function closeSession(Player $player) : bool{
		$session = $this->getSession($player);
		if($session === null){
			return false;
		}

		$session->close();

		return true;
	}

	public function onPlayerItemUse(PlayerItemUseEvent $event) : void{
		$session = $this->sessionsByPlayerId[$event->getPlayer()->getId()] ?? null;
		if($session !== null){
			$session->handleItemUse($event);
		}
	}

	public function onPlayerInteract(PlayerInteractEvent $event) : void{
		$session = $this->sessionsByPlayerId[$event->getPlayer()->getId()] ?? null;
		if($session !== null){
			$session->handleInteract($event);
		}
	}

	public function onBlockBreak(BlockBreakEvent $event) : void{
		$session = $this->sessionsByPlayerId[$event->getPlayer()->getId()] ?? null;
		if($session !== null){
			$session->handleBlockBreak($event);
		}
	}

	public function onBlockPlace(BlockPlaceEvent $event) : void{
		$session = $this->sessionsByPlayerId[$event->getPlayer()->getId()] ?? null;
		if($session !== null){
			$session->handleBlockPlace($event);
		}
	}

	public function onPlayerDropItem(PlayerDropItemEvent $event) : void{
		$session = $this->sessionsByPlayerId[$event->getPlayer()->getId()] ?? null;
		if($session !== null){
			$session->handleItemDrop($event);
		}
	}

	public function onPlayerChat(PlayerChatEvent $event) : void{
		$session = $this->sessionsByPlayerId[$event->getPlayer()->getId()] ?? null;
		if($session !== null){
			$session->handleChat($event);
		}
	}

	/**
	 * Whoever goes to another world is no longer editing.
	 *
	 * @priority MONITOR
	 */
	public function onEntityTeleport(EntityTeleportEvent $event) : void{
		$session = $this->sessionsByPlayerId[$event->getEntity()->getId()] ?? null;
		if($session !== null && $event->getFrom()->world === $session->getWorld() && $event->getTo()->world !== $session->getWorld()){
			$session->closeWithoutTeleport($this->plugin->getScheduler());
		}
	}

	public function onPlayerQuit(PlayerQuitEvent $event) : void{
		$this->closeSession($event->getPlayer());
	}
}