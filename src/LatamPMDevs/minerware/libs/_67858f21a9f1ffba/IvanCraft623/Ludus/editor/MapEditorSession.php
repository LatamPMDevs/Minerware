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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\editor;

use Closure;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\item\ItemTag;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\lobby\ServerLobby;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\map\Map;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\map\MapManager;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\player\PlayerResetTrait;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\world\template\WorldTemplateException;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\world\WorldArchive;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\player\PlayerChatEvent;
use pocketmine\event\player\PlayerDropItemEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\Item;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskScheduler;
use pocketmine\utils\ObjectSet;
use pocketmine\world\World;
use pocketmine\world\WorldException;

/**
 * A player who is setting up a map, with tools in their hotbar. Extend it and register yours.
 */
abstract class MapEditorSession{
	use PlayerResetTrait{
		resetPlayer as protected;
	}

	public const TAG_TOOL_ID = "LudusEditorTool"; //TAG_String

	/** @var array<string, EditorTool> tool ID => tool */
	private array $tools = [];

	private bool $closed = false;

	/** @var ObjectSet<Closure() : void> */
	private readonly ObjectSet $closeHooks;

	public function __construct(
		protected readonly Player $player,
		protected readonly World $world,
		protected readonly ServerLobby $serverLobby
	){
		$this->closeHooks = new ObjectSet();
	}

	/**
	 * @internal used by {@see MapEditorManager}
	 *
	 * @return ObjectSet<Closure() : void>
	 */
	public function getCloseHooks() : ObjectSet{
		return $this->closeHooks;
	}

	public function getPlayer() : Player{
		return $this->player;
	}

	public function getWorld() : World{
		return $this->world;
	}

	public function isClosed() : bool{
		return $this->closed;
	}

	/**
	 * Takes the player to the world, in creative and with the tools.
	 *
	 * @internal used by {@see MapEditorManager}
	 *
	 * @return ?MapEditorRefusal why they could not go, and then nothing changes, or null if they did
	 */
	public function open() : ?MapEditorRefusal{
		try{
			$spawn = $this->world->getSafeSpawn();
		}catch(WorldException){
			return MapEditorRefusal::SPAWN_NOT_GENERATED;
		}

		$this->world->loadChunk($spawn->getFloorX() >> 4, $spawn->getFloorZ() >> 4);
		if(!$this->player->teleport($spawn)){
			return MapEditorRefusal::TELEPORT_CANCELLED;
		}

		$this->world->setAutoSave(true); // without it, what is built is lost when its chunk unloads
		$this->resetPlayer($this->player, GameMode::CREATIVE); // after the teleport, which takes them out of their match
		$this->onOpen();
		$this->equipTools();

		return null;
	}

	/**
	 * Adds an item to the hotbar. Call it in {@see self::onOpen()}.
	 */
	protected function registerTool(EditorTool $tool) : void{
		$this->tools[$tool->id] = $tool;
	}

	protected function equipTools() : void{
		$inventory = $this->player->getInventory();

		$inventory->clearAll();

		foreach($this->tools as $tool){
			$tagged = ItemTag::setString(clone $tool->item, self::TAG_TOOL_ID, $tool->id);
			$inventory->setItem($tool->hotbarSlot, $tagged);
		}
	}

	public function handleItemUse(PlayerItemUseEvent $event) : void{
		$tool = $this->resolveTool($event->getItem());
		if($tool !== null){
			$event->cancel();
			$tool->handleUse($event);
		}
	}

	/**
	 * A tool can be an axe or a hoe, which would change the blocks.
	 */
	public function handleInteract(PlayerInteractEvent $event) : void{
		if($event->getAction() === PlayerInteractEvent::RIGHT_CLICK_BLOCK && $this->resolveTool($event->getItem()) !== null){
			$event->cancel();
		}
	}

	public function handleItemDrop(PlayerDropItemEvent $event) : void{
		if($this->resolveTool($event->getItem()) !== null){
			$event->cancel();
		}
	}

	public function handleBlockBreak(BlockBreakEvent $event) : void{
		$tool = $this->resolveTool($event->getItem());
		if($tool !== null){
			$event->cancel();
			$tool->handleBlockBreak($event);
		}
	}

	public function handleBlockPlace(BlockPlaceEvent $event) : void{
		if($this->resolveTool($event->getItem()) !== null){
			$event->cancel();
		}
	}

	public function handleChat(PlayerChatEvent $event) : void{
	}

	/**
	 * Closes the editor and saves its map, which can be played right away. If the map can't have that name, the editor stays
	 * open. It closes before packing the world, because the files of an open one can change meanwhile.
	 *
	 * @template TMap of Map
	 *
	 * @param MapManager<TMap> $maps
	 * @param TMap             $map
	 *
	 * @throws WorldTemplateException if it could not be saved. The world is still in the worlds folder
	 */
	protected function closeAndSaveMap(MapManager $maps, Map $map) : void{
		$maps->validateName($map->getName());

		$worldPath = $this->world->getProvider()->getPath();
		$this->world->save(true);
		$this->close();
		WorldArchive::pack($worldPath, $maps->getWorldPath($map->getName()));
		$maps->saveMap($map);
	}

	/**
	 * Takes the player back to the lobby and unloads the world.
	 */
	public function close() : void{
		if($this->closed){
			return;
		}

		$this->finish();
		if($this->player->isOnline()){
			$this->serverLobby->send($this->player);
		}
		$this->unloadWorld();
	}

	/**
	 * Closes the editor of a player who is being teleported to another world. This one is unloaded once they are out.
	 *
	 * @internal used by {@see MapEditorManager}
	 */
	public function closeWithoutTeleport(TaskScheduler $scheduler) : void{
		if($this->closed){
			return;
		}

		$this->finish();
		$scheduler->scheduleDelayedTask(new ClosureTask($this->unloadWorld(...)), 1);
	}

	private function finish() : void{
		$this->closed = true;
		$this->onClose();
		foreach($this->closeHooks as $hook){
			$hook();
		}

		// Also when they disconnect, or they would come back in creative and with the tools.
		$this->resetPlayer($this->player, $this->player->getServer()->getGamemode());
	}

	private function unloadWorld() : void{
		// If the server crashed in the middle of a world tick, that world can't be unloaded.
		if($this->world->isLoaded() && !$this->world->isDoingTick()){
			$this->player->getServer()->getWorldManager()->unloadWorld($this->world, true);
		}
	}

	/**
	 * Called before the player gets their tools, to register them.
	 */
	protected function onOpen() : void{
	}

	/**
	 * Called when the editor closes.
	 */
	protected function onClose() : void{
	}

	private function resolveTool(Item $item) : ?EditorTool{
		$id = ItemTag::getString($item, self::TAG_TOOL_ID);
		return $id !== null ? ($this->tools[$id] ?? null) : null;
	}
}