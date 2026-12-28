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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network;

use Closure;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message\GameAnnouncement;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\network\message\ServerStatus;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\option\JoinOptionList;
use LogicException;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskScheduler;
use pocketmine\Server;
use pocketmine\utils\ObjectSet;
use function array_values;
use function count;
use function hrtime;
use function strtolower;

/**
 * The games of the network, what players can ask of each and how their matches are doing. A lobby uses it for its menus, signs
 * and NPCs without having the games, and a matchmaking service to choose a match.
 */
final class GameDirectory{

	public const DEFAULT_TIMEOUT_SECONDS = 5;
	/** Longer than the time between two of them, so a server that is back soon still has its options. */
	private const ANNOUNCEMENT_TIMEOUT_SECONDS = 30;

	/** @var array<string, array<string, ServerRecord>> game ID => address => server */
	private array $servers = [];

	private bool $enabled = false;

	/** @var ObjectSet<Closure() : void> */
	private readonly ObjectSet $changeHooks;

	/** @var Closure() : float */
	private readonly Closure $clock;

	/**
	 * @param int                $timeoutSeconds how long a server can be silent before it is taken as down
	 * @param ?Closure() : float $clock          current time in seconds, or null for the real time
	 */
	public function __construct(private readonly int $timeoutSeconds = self::DEFAULT_TIMEOUT_SECONDS, ?Closure $clock = null){
		$this->changeHooks = new ObjectSet();
		$this->clock = $clock ?? static fn() : float => hrtime(true) / 1e9;
	}

	/**
	 * Listens to what the servers say in a connection. A service calls it once for each server.
	 */
	public function listen(NetworkConnection $connection) : void{
		$connection
			->addHandler(GameAnnouncement::class, function(GameAnnouncement $announcement) : void{
				$expiresAt = ($this->clock)() + self::ANNOUNCEMENT_TIMEOUT_SECONDS;
				$this->getRecord($announcement->gameId, $announcement->server)->setAnnouncement($announcement, $expiresAt);
				$this->notifyChange();
			})
			->addHandler(ServerStatus::class, function(ServerStatus $status) : void{
				$this->getRecord($status->gameId, $status->server)->setStatus($status, ($this->clock)() + $this->timeoutSeconds);
				$this->notifyChange();
			});
	}

	/**
	 * Called when something is known of a server, or it is taken as down.
	 *
	 * @return ObjectSet<Closure() : void>
	 */
	public function getChangeHooks() : ObjectSet{
		return $this->changeHooks;
	}

	/**
	 * Calls {@see self::expireServers()} every second. Call it once. A service that is not a server calls it on its own.
	 */
	public function enable(TaskScheduler $scheduler) : void{
		if($this->enabled){
			throw new LogicException("It is already enabled");
		}

		$this->enabled = true;
		$scheduler->scheduleRepeatingTask(new ClosureTask($this->expireServers(...)), Server::TARGET_TICKS_PER_SECOND);
	}

	/**
	 * Forgets the servers that are down.
	 */
	public function expireServers() : void{
		$now = ($this->clock)();
		$changed = false;

		foreach($this->servers as $gameId => $servers){
			foreach($servers as $address => $server){
				$changed = $server->expire($now) || $changed;
				if($server->isEmpty()){
					unset($this->servers[$gameId][$address]);
				}
			}
			if(count($this->servers[$gameId]) === 0){
				unset($this->servers[$gameId]);
			}
		}
		if($changed){
			$this->notifyChange();
		}
	}

	/**
	 * @return list<string>
	 */
	public function getGameIds() : array{
		$gameIds = [];

		foreach($this->servers as $gameId => $servers){
			foreach($servers as $server){
				if(!$server->isDown()){
					$gameIds[] = (string) $gameId;
					break;
				}
			}
		}

		return $gameIds;
	}

	/**
	 * Returns everything players can ask of a game, on any of its servers.
	 */
	public function getOptions(string $gameId) : JoinOptionList{
		$options = [];

		foreach($this->servers[$gameId] ?? [] as $server){
			if($server->isDown()){
				continue;
			}
			foreach($server->getAnnouncement()->options ?? [] as $option){
				$options[$option->getTypeId() . "\0" . strtolower($option->getName())] = $option;
			}
		}

		return new JoinOptionList(array_values($options));
	}

	/**
	 * Returns the servers of a game that are up.
	 *
	 * @return list<GameServer>
	 */
	public function getServers(string $gameId) : array{
		$servers = [];

		foreach($this->servers[$gameId] ?? [] as $server){
			$status = $server->getStatus();
			if($status !== null){
				$servers[] = new GameServer($status, $server->getAnnouncement());
			}
		}

		return $servers;
	}

	private function getRecord(string $gameId, ServerAddress $address) : ServerRecord{
		return $this->servers[$gameId][(string) $address] ??= new ServerRecord();
	}

	private function notifyChange() : void{
		foreach($this->changeHooks as $hook){
			$hook();
		}
	}
}