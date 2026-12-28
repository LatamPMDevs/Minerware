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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\arena;

use Closure;
use pocketmine\event\block\BlockEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityEvent;
use pocketmine\event\Event;
use pocketmine\event\inventory\InventoryTransactionEvent;
use pocketmine\event\world\WorldEvent;
use pocketmine\player\Player;
use function is_a;
use function method_exists;

/**
 * Tells which arena an event belongs to.
 *
 * @internal used by {@see ArenaListener}
 */
final class EventArenaFinder{

	/** @var array<class-string<Event>, Closure(Event) : ?Arena> */
	private array $customEvents = [];

	/**
	 * @param ArenaManager<covariant Arena> $arenaManager
	 */
	public function __construct(private readonly ArenaManager $arenaManager){
	}

	/**
	 * @template TEvent of Event
	 * @param class-string<TEvent>     $eventClass
	 * @param Closure(TEvent) : ?Arena $findArena
	 */
	public function registerCustomEvent(string $eventClass, Closure $findArena) : void{
		$this->customEvents[$eventClass] = static fn(Event $event) : ?Arena => $event instanceof $eventClass ? $findArena($event) : null;
	}

	/**
	 * Returns the function that finds the arena of the events of a class, or null if nothing in them says which one it is.
	 *
	 * @param class-string<Event> $eventClass
	 *
	 * @return ?Closure(Event) : ?Arena
	 */
	public function getFinder(string $eventClass) : ?Closure{
		if(isset($this->customEvents[$eventClass])){
			return $this->customEvents[$eventClass];
		}

		foreach([EntityEvent::class, BlockEvent::class, WorldEvent::class, InventoryTransactionEvent::class] as $supportedClass){
			if(is_a($eventClass, $supportedClass, true)){
				return $this->findArena(...);
			}
		}
		if(method_exists($eventClass, "getPlayer")){
			return $this->findArena(...);
		}

		return null;
	}

	/**
	 * Returns the player an event is about, or null if it is not about one.
	 */
	public function findPlayer(Event $event) : ?Player{
		$player = match(true){
			$event instanceof EntityEvent => $event->getEntity(),
			$event instanceof InventoryTransactionEvent => $event->getTransaction()->getSource(),
			method_exists($event, "getPlayer") => $event->getPlayer(),
			default => null
		};

		return $player instanceof Player ? $player : null;
	}

	private function findArena(Event $event) : ?Arena{
		$player = $this->findPlayer($event);
		$damager = $event instanceof EntityDamageByEntityEvent ? $event->getDamager() : null;
		$arena = $player !== null ? $this->arenaManager->getArenaByPlayer($player) : null;
		if($arena === null && $damager instanceof Player){
			$arena = $this->arenaManager->getArenaByPlayer($damager);
		}
		if($arena !== null || $player !== null){
			return $arena;
		}

		$world = match(true){
			$event instanceof EntityEvent => $event->getEntity()->getWorld(),
			$event instanceof BlockEvent => $event->getBlock()->getPosition()->getWorld(),
			$event instanceof WorldEvent => $event->getWorld(),
			default => null
		};

		return $world !== null ? $this->arenaManager->getArenaByWorld($world) : null;
	}
}