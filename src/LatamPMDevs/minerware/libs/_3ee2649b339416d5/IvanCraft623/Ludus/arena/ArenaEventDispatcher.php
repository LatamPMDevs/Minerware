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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\arena;

use Closure;
use InvalidArgumentException;
use pocketmine\event\Cancellable;
use pocketmine\event\Event;
use pocketmine\event\EventPriority;
use pocketmine\event\ListenerMethodTags;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\Utils;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use function count;
use function is_a;
use function strtolower;

/**
 * Sends each event to the {@see ArenaEventHandler} of its arena, and then to the one of the current phase.
 *
 * It finds the methods of a handler as PocketMine-MP does with a listener, once per class. PocketMine-MP can't do it
 * here, because it would call the handlers of every arena for every event of the server.
 *
 * @internal used by {@see ArenaListener}
 */
final class ArenaEventDispatcher{

	/** @var array<class-string<ArenaEventHandler>, array<string, non-empty-list<string>>> handler => registration key => method names */
	private array $handlerMethods = [];

	/** @var array<string, true> registration key, made of the event, its priority and whether it handles cancelled ones => true */
	private array $registrations = [];

	public function __construct(
		private readonly PluginBase $plugin,
		private readonly EventArenaFinder $arenaFinder
	){
	}

	/**
	 * Registers the events a handler has methods for, except those that are already registered.
	 *
	 * @param class-string<ArenaEventHandler> $handlerClass
	 */
	public function registerHandler(string $handlerClass) : void{
		$methods = [];

		foreach((new ReflectionClass($handlerClass))->getMethods(ReflectionMethod::IS_PUBLIC) as $method){
			$eventClass = $this->getHandledEvent($method);
			if($eventClass === null){
				continue;
			}

			$tags = Utils::parseDocComment((string) $method->getDocComment());
			if(isset($tags[ListenerMethodTags::NOT_HANDLER])){
				continue;
			}

			$priority = EventPriority::fromString($tags[ListenerMethodTags::PRIORITY] ?? "NORMAL");
			$handleCancelled = $this->parseHandleCancelled($method, $tags[ListenerMethodTags::HANDLE_CANCELLED] ?? "false");
			$key = "$eventClass:$priority:" . ($handleCancelled ? "cancelled" : "");
			$methods[$key][] = $method->getName();

			if(!isset($this->registrations[$key])){
				$findArena = $this->arenaFinder->getFinder($eventClass)
					?? throw new InvalidArgumentException("{$method->class}::{$method->getName()}() listens to $eventClass, which does not say which arena it belongs to. " .
						"Tell it with ArenaListener::registerCustomEvent()");
				$this->registrations[$key] = true;
				$this->registerEvent($eventClass, function(Event $event) use ($findArena, $key, $handleCancelled) : void{
					$arena = $findArena($event);
					if($arena !== null){
						$this->callHandlers(
							$arena,
							fn(ArenaEventHandler $handler) => $this->callMethods($handler, $key, $event, $handleCancelled),
							static fn() : bool => self::isHandled($event, $handleCancelled) && $findArena($event) === $arena
						);
					}
				}, $priority, $handleCancelled);
			}
		}

		$this->handlerMethods[$handlerClass] = $methods;
	}

	/**
	 * Calls the handler of an arena and then the one of its phase, unless the first one ended the phase or the event is no
	 * longer for them, for example because the player left.
	 *
	 * @param Closure(ArenaEventHandler) : void $call
	 * @param Closure() : bool                  $isStillForPhase
	 */
	public function callHandlers(Arena $arena, Closure $call, Closure $isStillForPhase) : void{
		$arenaHandler = $arena->getEventHandler();
		$phaseHandler = $arena->getPhase()->getEventHandler();

		if($arenaHandler !== null){
			$call($arenaHandler);
		}
		if($phaseHandler !== null && $phaseHandler === $arena->getPhase()->getEventHandler() && $isStillForPhase()){
			$call($phaseHandler);
		}
	}

	private function callMethods(ArenaEventHandler $handler, string $key, Event $event, bool $handleCancelled) : void{
		foreach($this->handlerMethods[$handler::class][$key] ?? [] as $method){
			if(self::isHandled($event, $handleCancelled)){
				$handler->$method($event);
			}
		}
	}

	/**
	 * Same rule as PocketMine-MP: once an event is cancelled, only those who ask for cancelled ones get it.
	 */
	private static function isHandled(Event $event, bool $handleCancelled) : bool{
		return $handleCancelled || !$event instanceof Cancellable || !$event->isCancelled();
	}

	/**
	 * Same rule as a {@see Listener}: a public method whose only parameter is an event.
	 *
	 * @return ?class-string<Event>
	 */
	private function getHandledEvent(ReflectionMethod $method) : ?string{
		$parameters = $method->getParameters();
		$type = count($parameters) === 1 ? $parameters[0]->getType() : null;
		if($method->isStatic() || !$type instanceof ReflectionNamedType){
			return null;
		}

		$class = $type->getName();

		return is_a($class, Event::class, true) ? $class : null;
	}

	/**
	 * Same rule as PocketMine-MP: the tag alone means true.
	 */
	private function parseHandleCancelled(ReflectionMethod $method, string $value) : bool{
		return match(strtolower($value)){
			"", "true" => true,
			"false" => false,
			default => throw new InvalidArgumentException("{$method->class}::{$method->getName()}() has an invalid @" . ListenerMethodTags::HANDLE_CANCELLED . " value \"$value\"")
		};
	}

	/**
	 * @param class-string<Event>   $eventClass
	 * @param Closure(Event) : void $handler
	 */
	private function registerEvent(string $eventClass, Closure $handler, int $priority, bool $handleCancelled) : void{
		$this->plugin->getServer()->getPluginManager()->registerEvent($eventClass, $handler, $priority, $this->plugin, $handleCancelled);
	}
}