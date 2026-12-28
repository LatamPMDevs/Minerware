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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena;

use Closure;
use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena\phase\ArenaPhase;
use LogicException;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskHandler;
use pocketmine\scheduler\TaskScheduler;
use pocketmine\utils\ObjectSet;
use pocketmine\world\World;
use Ramsey\Uuid\UuidInterface;
use WeakMap;
use function array_keys;
use function array_shift;
use function array_values;
use function count;

/**
 * The arenas of a game, and which one each player is in. It ticks them, and its hooks tell what happens in any of them.
 *
 * Use it as it is, or extend it to give your game its own way to create and find arenas.
 *
 * @template TArena of Arena = Arena
 */
class ArenaManager{

	/** @var array<string, TArena> binary UUID bytes => arena */
	private array $arenas = [];

	/** @var array<string, TArena> uppercase private code => arena */
	private array $arenasByCode = [];

	/** @var array<int, TArena> player entity ID => arena */
	private array $arenasByPlayerId = [];

	/** @var array<string, list<Closure() : void>> binary UUID bytes => stops following the arena's players */
	private array $playerHookRemovers = [];

	private bool $closingAll = false;

	/** @var array<string, bool> binary UUID bytes => whether it was joinable the last time */
	private array $joinableStates = [];

	/** @var WeakMap<World, TArena> the last answers of {@see self::getArenaByWorld()} */
	private WeakMap $arenasByWorld;

	/** @var ?TaskHandler<ClosureTask> */
	private ?TaskHandler $tickTask = null;

	/**
	 * @var ObjectSet<Closure(TArena, list<Player>) : void>
	 * @phpstan-var ObjectSet<Closure(TArena $arena, list<Player> $participants) : void>
	 */
	private readonly ObjectSet $matchStartHooks;

	/**
	 * @var ObjectSet<Closure(TArena, list<Player>, list<Player>, int) : void>
	 * @phpstan-var ObjectSet<Closure(TArena $arena, list<Player> $winners, list<Player> $participants, int $durationSeconds) : void>
	 */
	private readonly ObjectSet $matchEndHooks;

	/**
	 * @var ObjectSet<Closure(TArena) : void>
	 * @phpstan-var ObjectSet<Closure(TArena $arena) : void>
	 */
	private readonly ObjectSet $arenaCloseHooks;

	/**
	 * @var ObjectSet<Closure(TArena) : void>
	 * @phpstan-var ObjectSet<Closure(TArena $arena) : void>
	 */
	private readonly ObjectSet $arenaReleaseHooks;

	/**
	 * @var ObjectSet<Closure(TArena, Player, bool) : void>
	 * @phpstan-var ObjectSet<Closure(TArena $arena, Player $player, bool $spectator) : void>
	 */
	private readonly ObjectSet $arenaPlayerJoinHooks;

	/**
	 * @var ObjectSet<Closure(TArena, Player, bool) : void>
	 * @phpstan-var ObjectSet<Closure(TArena $arena, Player $player, bool $wasSpectator) : void>
	 */
	private readonly ObjectSet $arenaPlayerLeaveHooks;

	/** @var ObjectSet<Closure() : void> */
	private readonly ObjectSet $availabilityChangeHooks;

	/** @var array<class-string<ArenaEventHandler>, true> */
	private array $eventHandlerClasses = [];

	/** @var ObjectSet<Closure(class-string<ArenaEventHandler>) : void> */
	private readonly ObjectSet $eventHandlerClassHooks;

	public function __construct(){
		$this->arenasByWorld = new WeakMap();
		$this->eventHandlerClassHooks = new ObjectSet();
		$this->matchStartHooks = new ObjectSet();
		$this->matchEndHooks = new ObjectSet();
		$this->arenaCloseHooks = new ObjectSet();
		$this->arenaReleaseHooks = new ObjectSet();
		$this->arenaPlayerJoinHooks = new ObjectSet();
		$this->arenaPlayerLeaveHooks = new ObjectSet();
		$this->availabilityChangeHooks = new ObjectSet();
	}

	/**
	 * Starts the single 1-tick update loop driving all active arenas.
	 *
	 * @internal used by {@see ArenaListener::enable()}
	 */
	public function startTicking(TaskScheduler $scheduler) : void{
		if($this->tickTask !== null){
			throw new LogicException("The arenas are already ticking. Only one ArenaListener can be enabled for them");
		}

		$this->tickTask = $scheduler->scheduleRepeatingTask(new ClosureTask($this->tick(...)), 1);
	}

	private function stopTicking() : void{
		if($this->tickTask !== null){
			$this->tickTask->cancel();
			$this->tickTask = null;
		}
	}

	/**
	 * @param TArena $arena
	 */
	public function registerArena(Arena $arena) : void{
		$key = $arena->getUniqueId()->getBytes();
		if(isset($this->arenas[$key])){
			throw new InvalidArgumentException("Arena '{$arena->getUniqueId()->toString()}' is already registered");
		}

		if($arena->getLifecycle()->isClosed()){
			throw new InvalidArgumentException("Arena '{$arena->getUniqueId()->toString()}' is already closed");
		}

		$code = $arena->getCode();
		if($code !== null){
			$normalized = ArenaCode::normalize($code);
			if(isset($this->arenasByCode[$normalized])){
				throw new InvalidArgumentException("Arena code '$normalized' is already in use");
			}
			$this->arenasByCode[$normalized] = $arena;
		}

		$this->arenas[$key] = $arena;

		$this->followPlayers($arena, $key);
		$this->followLifecycle($arena);
		$this->findEventHandlers($arena);
		$arena->getLifecycle()->start();
		$this->updateJoinableState($arena);
		if($this->closingAll){
			$arena->close();
		}
	}

	/**
	 * @return ?TArena
	 */
	public function getArena(UuidInterface $arenaId) : ?Arena{
		return $this->arenas[$arenaId->getBytes()] ?? null;
	}

	/**
	 * @return ?TArena
	 */
	public function getArenaByCode(string $code) : ?Arena{
		return $this->arenasByCode[ArenaCode::normalize($code)] ?? null;
	}

	/**
	 * @return ?TArena
	 */
	public function getArenaByPlayer(Player $player) : ?Arena{
		return $this->arenasByPlayerId[$player->getId()] ?? null;
	}

	/**
	 * @return ?TArena
	 */
	public function getArenaByWorld(World $world) : ?Arena{
		$known = $this->arenasByWorld[$world] ?? null;
		if($known !== null && $known->isArenaWorld($world)){
			return $known;
		}

		foreach($this->arenas as $arena){
			if($arena->isArenaWorld($world)){
				return $this->arenasByWorld[$world] = $arena;
			}
		}

		return null;
	}

	/**
	 * @return list<TArena>
	 */
	public function getArenas() : array{
		return array_values($this->arenas);
	}

	/**
	 * How many are inside the matches, with the spectators.
	 */
	public function getPlayerCount() : int{
		return count($this->arenasByPlayerId);
	}

	/**
	 * Keeps the player index, the current phase and the hooks up to date with who is in the arena.
	 *
	 * @param TArena $arena
	 */
	private function followPlayers(Arena $arena, string $key) : void{
		$players = $arena->getPlayers();
		$onJoin = fn(Player $player, bool $spectator) => $this->handlePlayerJoin($arena, $player, $spectator);
		$onLeave = fn(Player $player, bool $wasSpectator) => $this->handlePlayerLeave($arena, $player, $wasSpectator);
		$onPostLeave = fn(Player $player, bool $wasSpectator) => $this->handlePlayerPostLeave($arena, $player, $wasSpectator);
		$onSpectatorChange = fn(Player $player, bool $spectator) => $this->notifyAvailabilityChange();
		$onHeldPlacesChange = fn() => $this->notifyAvailabilityChange();

		foreach($players as $player){
			$this->arenasByPlayerId[$player->getId()] = $arena;
		}

		$players->getJoinHooks()->add($onJoin);
		$players->getLeaveHooks()->add($onLeave);
		$players->getPostLeaveHooks()->add($onPostLeave);
		$players->getSpectatorChangeHooks()->add($onSpectatorChange);
		$players->getHeldPlaces()->getChangeHooks()->add($onHeldPlacesChange);
		$this->playerHookRemovers[$key] = [
			static fn() => $players->getJoinHooks()->remove($onJoin),
			static fn() => $players->getLeaveHooks()->remove($onLeave),
			static fn() => $players->getPostLeaveHooks()->remove($onPostLeave),
			static fn() => $players->getSpectatorChangeHooks()->remove($onSpectatorChange),
			static fn() => $players->getHeldPlaces()->getChangeHooks()->remove($onHeldPlacesChange)
		];
	}

	/**
	 * @param TArena $arena
	 */
	private function followLifecycle(Arena $arena) : void{
		$lifecycle = $arena->getLifecycle();

		$lifecycle->getPhaseChangeHooks()->add(function(ArenaPhase $previous, ArenaPhase $next) use ($arena) : void{
			$this->addEventHandler($next);
			if($previous->getPolicy()->allowInventoryEdit && !$next->getPolicy()->allowInventoryEdit){
				foreach($arena->getPlayers() as $player){
					$player->removeCurrentWindow(); // while they can still move items, or they lose what is on the cursor
				}
			}
		});
		$lifecycle->getPhaseStartHooks()->add(fn() => $this->notifyAvailabilityChange());
		$lifecycle->getMatchStartHooks()->add(fn() => $this->handleMatchStart($arena));
		$lifecycle->getMatchEndHooks()->add(fn(array $winners, int $durationSeconds) => $this->handleMatchEnd($arena, $winners, $durationSeconds));
		$lifecycle->getCloseHooks()->add(fn() => $this->handleClose($arena));
		$lifecycle->getReleaseHooks()->add(fn() => $this->handleRelease($arena));
	}

	/**
	 * @param TArena $arena
	 */
	private function handlePlayerJoin(Arena $arena, Player $player, bool $spectator) : void{
		$this->arenasByPlayerId[$player->getId()] = $arena;

		foreach($this->arenaPlayerJoinHooks as $hook){
			$hook($arena, $player, $spectator);
		}
		if($arena->getPlayers()->contains($player) && $arena->getLifecycle()->isPhaseRunning()){
			$phase = $arena->getPhase();
			if($spectator){
				$phase->onSpectatorJoin($player);
			}else{
				$phase->onPlayerJoin($player);
			}
		}

		$this->notifyAvailabilityChange();
	}

	/**
	 * @param TArena $arena
	 */
	private function handlePlayerLeave(Arena $arena, Player $player, bool $wasSpectator) : void{
		$playerId = $player->getId();

		if(($this->arenasByPlayerId[$playerId] ?? null) === $arena){
			unset($this->arenasByPlayerId[$playerId]);
		}
		if($arena->getLifecycle()->isPhaseRunning()){
			$phase = $arena->getPhase();
			if($wasSpectator){
				$phase->onSpectatorLeave($player);
			}else{
				$phase->onPlayerLeave($player);
			}
		}

		$this->notifyAvailabilityChange();
	}

	/**
	 * @param TArena $arena
	 */
	private function handlePlayerPostLeave(Arena $arena, Player $player, bool $wasSpectator) : void{
		foreach($this->arenaPlayerLeaveHooks as $hook){
			$hook($arena, $player, $wasSpectator);
		}
	}

	/**
	 * @param TArena $arena
	 */
	private function handleMatchStart(Arena $arena) : void{
		$participants = array_values($arena->getPlayers()->getParticipants());

		foreach($this->matchStartHooks as $hook){
			$hook($arena, $participants);
		}
		$this->notifyAvailabilityChange();
	}

	/**
	 * @param TArena       $arena
	 * @param list<Player> $winners
	 */
	private function handleMatchEnd(Arena $arena, array $winners, int $durationSeconds) : void{
		$participants = array_values($arena->getPlayers()->getParticipants());

		foreach($this->matchEndHooks as $hook){
			$hook($arena, $winners, $participants, $durationSeconds);
		}
	}

	/**
	 * @param TArena $arena
	 */
	private function handleClose(Arena $arena) : void{
		foreach($this->arenaCloseHooks as $hook){
			$hook($arena);
		}
	}

	/**
	 * @param TArena $arena
	 */
	private function handleRelease(Arena $arena) : void{
		$this->forgetArena($arena);
		foreach($this->arenaReleaseHooks as $hook){
			$hook($arena);
		}
	}

	private function forgetArena(Arena $arena) : void{
		$key = $arena->getUniqueId()->getBytes();
		$code = $arena->getCode();

		foreach($this->playerHookRemovers[$key] as $remove){
			$remove();
		}
		unset($this->arenas[$key], $this->playerHookRemovers[$key], $this->joinableStates[$key]);
		if($code !== null){
			unset($this->arenasByCode[ArenaCode::normalize($code)]);
		}

		foreach($this->arenasByPlayerId as $playerId => $mapped){
			if($mapped === $arena){
				unset($this->arenasByPlayerId[$playerId]);
			}
		}
		foreach($this->arenasByWorld as $world => $mapped){
			if($mapped === $arena){
				unset($this->arenasByWorld[$world]);
			}
		}

		$this->notifyAvailabilityChange();
	}

	/**
	 * Stops ticking and closes every arena. Call it when the plugin is disabled, so everyone gets out before the server stops.
	 */
	public function closeAll() : void{
		$this->closingAll = true;
		$this->stopTicking();
		$this->closeArenas(array_values($this->arenas));
	}

	/**
	 * @param list<TArena> $arenas
	 */
	private function closeArenas(array $arenas) : void{
		$arena = array_shift($arenas);
		if($arena === null){
			return;
		}

		try{
			$arena->close();
		}finally{
			$this->closeArenas($arenas); // an error in one doesn't leave players inside the rest
		}
	}

	/**
	 * Advances every registered arena by 1 tick.
	 */
	public function tick() : void{
		foreach($this->arenas as $arena){
			$arena->getPlayers()->getHeldPlaces()->tick();
			$arena->getLifecycle()->tick();

			// A phase can change its event handler or stop being joinable by itself.
			$this->findEventHandlers($arena);
			$this->updateJoinableState($arena);
		}
	}

	private function updateJoinableState(Arena $arena) : void{
		$key = $arena->getUniqueId()->getBytes();
		$isJoinable = $arena->isJoinable();

		if(isset($this->arenas[$key]) && ($this->joinableStates[$key] ?? null) !== $isJoinable){
			$this->joinableStates[$key] = $isJoinable;
			$this->notifyAvailabilityChange();
		}
	}

	private function findEventHandlers(Arena $arena) : void{
		$this->addEventHandler($arena);
		$this->addEventHandler($arena->getPhase());
	}

	private function addEventHandler(Arena|ArenaPhase $owner) : void{
		$handler = $owner->getEventHandler();
		if($handler !== $owner->getEventHandler()){
			throw new LogicException($owner::class . "::getEventHandler() must return the same object each time. Create it in the constructor");
		}
		if($handler === null || isset($this->eventHandlerClasses[$handler::class])){
			return;
		}

		$this->eventHandlerClasses[$handler::class] = true;
		foreach($this->eventHandlerClassHooks as $hook){
			$hook($handler::class);
		}
	}

	/**
	 * @internal used by {@see ArenaListener}
	 *
	 * @return list<class-string<ArenaEventHandler>> every kind of handler that arenas and phases have used
	 */
	public function getEventHandlerClasses() : array{
		return array_keys($this->eventHandlerClasses);
	}

	/**
	 * Called the first time an arena or phase uses a kind of handler.
	 *
	 * @internal used by {@see ArenaListener}
	 *
	 * @return ObjectSet<Closure(class-string<ArenaEventHandler>) : void>
	 */
	public function getEventHandlerClassHooks() : ObjectSet{
		return $this->eventHandlerClassHooks;
	}

	/**
	 * Called when an arena says that its match begins, with everyone who plays it.
	 *
	 * @return ObjectSet<Closure(TArena, list<Player>) : void>
	 * @phpstan-return ObjectSet<Closure(TArena $arena, list<Player> $participants) : void>
	 */
	public function getMatchStartHooks() : ObjectSet{
		return $this->matchStartHooks;
	}

	/**
	 * Called when an arena says that its match is over, with the winners, everyone who played and is still inside, and how
	 * many seconds it lasted.
	 *
	 * @return ObjectSet<Closure(TArena, list<Player>, list<Player>, int) : void>
	 * @phpstan-return ObjectSet<Closure(TArena $arena, list<Player> $winners, list<Player> $participants, int $durationSeconds) : void>
	 */
	public function getMatchEndHooks() : ObjectSet{
		return $this->matchEndHooks;
	}

	/**
	 * Called when an arena is about to close, while everyone is inside and its world is loaded.
	 *
	 * @return ObjectSet<Closure(TArena) : void>
	 * @phpstan-return ObjectSet<Closure(TArena $arena) : void>
	 */
	public function getArenaCloseHooks() : ObjectSet{
		return $this->arenaCloseHooks;
	}

	/**
	 * Called once an arena is closed, with nobody inside, so what was created for it can be removed.
	 *
	 * @return ObjectSet<Closure(TArena) : void>
	 * @phpstan-return ObjectSet<Closure(TArena $arena) : void>
	 */
	public function getArenaReleaseHooks() : ObjectSet{
		return $this->arenaReleaseHooks;
	}

	/**
	 * Called after someone joins an arena, to play or to watch.
	 *
	 * @return ObjectSet<Closure(TArena, Player, bool) : void>
	 * @phpstan-return ObjectSet<Closure(TArena $arena, Player $player, bool $spectator) : void>
	 */
	public function getArenaPlayerJoinHooks() : ObjectSet{
		return $this->arenaPlayerJoinHooks;
	}

	/**
	 * Called once whoever left is reset, so they can already enter another arena.
	 *
	 * @return ObjectSet<Closure(TArena, Player, bool) : void>
	 * @phpstan-return ObjectSet<Closure(TArena $arena, Player $player, bool $wasSpectator) : void>
	 */
	public function getArenaPlayerLeaveHooks() : ObjectSet{
		return $this->arenaPlayerLeaveHooks;
	}

	/**
	 * Called when the matches, the players or the places left change. It can happen many times per tick.
	 *
	 * @return ObjectSet<Closure() : void>
	 */
	public function getAvailabilityChangeHooks() : ObjectSet{
		return $this->availabilityChangeHooks;
	}

	/**
	 * Tells signs and NPCs that whether someone can play may have changed. Call it when it's because of something that Ludus
	 * doesn't see, such as the first map of your {@see \IvanCraft623\Ludus\join\ArenaFactory}.
	 */
	public function notifyAvailabilityChange() : void{
		foreach($this->availabilityChangeHooks as $hook){
			$hook();
		}
	}
}