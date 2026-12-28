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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\join\sign;

use Closure;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\join\JoinAvailability;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\join\JoinAvailabilityProvider;
use pocketmine\block\BaseSign;
use pocketmine\block\tile\Sign as SignTile;
use pocketmine\block\tile\Tile;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\SignChangeEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\world\ChunkLoadEvent;
use pocketmine\event\world\ChunkUnloadEvent;
use pocketmine\event\world\WorldUnloadEvent;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\world\World;
use function array_filter;
use function array_values;
use function count;

/**
 * Finds the join signs that are loaded, and refreshes them only when the {@see JoinAvailabilityProvider} says that something changed.
 */
final class JoinSignListener implements Listener{

	/** @var array<string, JoinSignPosition> */
	private array $signs = [];

	/** @var ?Closure() : void */
	private ?Closure $availabilityHook = null;

	private readonly JoinSignFormat $format;

	public function __construct(
		private readonly PluginBase $plugin,
		private readonly JoinAvailabilityProvider $availabilityProvider,
		private readonly JoinSignSettings $settings
	){
		$this->format = new JoinSignFormat($settings->marker);
	}

	public function enable() : void{
		$server = $this->plugin->getServer();
		$server->getPluginManager()->registerEvents($this, $this->plugin);

		foreach($server->getWorldManager()->getWorlds() as $world){
			foreach($world->getLoadedChunks() as $chunk){
				foreach($chunk->getTiles() as $tile){
					$this->indexTile($world, $tile);
				}
			}
		}

		$this->availabilityHook = $this->refresh(...);
		$this->availabilityProvider->getChangeHooks()->add($this->availabilityHook);
		$this->refresh();
	}

	public function disable() : void{
		if($this->availabilityHook !== null){
			$this->availabilityProvider->getChangeHooks()->remove($this->availabilityHook);
			$this->availabilityHook = null;
		}

		$this->signs = [];
	}

	/**
	 * Returns the signs that are loaded.
	 *
	 * @return list<JoinSignPosition>
	 */
	public function getSigns() : array{
		return array_values($this->signs);
	}

	/**
	 * @priority MONITOR
	 */
	public function onChunkLoad(ChunkLoadEvent $event) : void{
		$added = false;

		foreach($event->getChunk()->getTiles() as $tile){
			if($this->indexTile($event->getWorld(), $tile)){
				$added = true;
			}
		}

		if($added){
			$this->refresh();
		}
	}

	/**
	 * @priority MONITOR
	 */
	public function onChunkUnload(ChunkUnloadEvent $event) : void{
		$folder = $event->getWorld()->getFolderName();
		$chunkX = $event->getChunkX();
		$chunkZ = $event->getChunkZ();

		$this->signs = array_filter($this->signs, static fn(JoinSignPosition $sign) : bool => !$sign->isInChunk($folder, $chunkX, $chunkZ));
	}

	/**
	 * @priority MONITOR
	 */
	public function onWorldUnload(WorldUnloadEvent $event) : void{
		$folder = $event->getWorld()->getFolderName();
		$this->signs = array_filter($this->signs, static fn(JoinSignPosition $sign) : bool => $sign->worldFolder !== $folder);
	}

	public function onSignChange(SignChangeEvent $event) : void{
		if(!$event->isFrontFace() || !$this->format->isJoinSign($event->getNewText())){
			return;
		}

		$player = $event->getPlayer();
		if(!$player->hasPermission($this->settings->createPermission)){
			$event->cancel();
			if($this->settings->onNoPermission !== null){
				($this->settings->onNoPermission)($player);
			}
			return;
		}

		$pos = $event->getSign()->getPosition();

		$this->index($pos->getWorld(), $pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ());
		// Sign text is applied after SignChangeEvent finishes.
		$this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask($this->refresh(...)), 1);
	}

	public function onPlayerInteract(PlayerInteractEvent $event) : void{
		$block = $event->getBlock();
		if($event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK || !$block instanceof BaseSign){
			return;
		}

		$text = $block->getFaceText(true);
		if(!$this->format->isJoinSign($text)){
			return;
		}

		$event->cancel();
		($this->settings->onUse)($event->getPlayer(), $this->format->getFilter($text));
	}

	public function onBlockBreak(BlockBreakEvent $event) : void{
		$block = $event->getBlock();
		if(!$block instanceof BaseSign || !$this->format->isJoinSign($block->getFaceText(true))){
			return;
		}

		$player = $event->getPlayer();
		if(!$player->hasPermission($this->settings->removePermission)){
			$event->cancel();
			if($this->settings->onNoPermission !== null){
				($this->settings->onNoPermission)($player);
			}
		}
	}

	private function indexTile(World $world, Tile $tile) : bool{
		if($tile instanceof SignTile && $this->format->isJoinSign($tile->getText())){
			$pos = $tile->getPosition();
			$this->index($world, $pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ());
			return true;
		}

		return false;
	}

	private function index(World $world, int $x, int $y, int $z) : void{
		$this->signs[$world->getFolderName() . ":$x:$y:$z"] = new JoinSignPosition($world->getFolderName(), $x, $y, $z);
	}

	public function refresh() : void{
		if(count($this->signs) === 0){
			return;
		}

		$worldManager = $this->plugin->getServer()->getWorldManager();
		/** @var array<string, JoinAvailability> $availabilityByFilter */
		$availabilityByFilter = [];

		foreach($this->signs as $key => $position){
			$world = $worldManager->getWorldByName($position->worldFolder);
			if($world === null || !$world->isChunkLoaded($position->x >> 4, $position->z >> 4)){
				unset($this->signs[$key]);
				continue;
			}
			$sign = $world->getBlockAt($position->x, $position->y, $position->z);
			if(!$sign instanceof BaseSign || !$this->format->isJoinSign($sign->getFaceText(true))){
				unset($this->signs[$key]);
				continue;
			}
			$text = $sign->getFaceText(true);
			$filter = $this->format->getFilter($text);
			$availabilityByFilter[$filter ?? ""] ??= $this->availabilityProvider->getAvailability($filter);
			[$statusLine, $playersLine] = ($this->settings->formatLines)($availabilityByFilter[$filter ?? ""]);
			$updated = $this->format->withState($text, $statusLine, $playersLine);
			if($updated->getLines() !== $text->getLines()){
				$sign->setFaceText(true, $updated);
				$world->setBlockAt($position->x, $position->y, $position->z, $sign, false);
			}
		}
	}
}