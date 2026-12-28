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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join;

use Closure;
use InvalidArgumentException;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskScheduler;
use pocketmine\Server;
use pocketmine\utils\ObjectSet;

/**
 * Tells signs and NPCs about the changes of another provider at most once per interval, all together, because hundreds can
 * happen in a moment. Share one between all of them, so the matches are only counted once each time.
 */
final class ThrottledAvailabilityProvider implements JoinAvailabilityProvider{

	public const DEFAULT_INTERVAL_SECONDS = 1;

	private bool $refreshScheduled = false;

	/** @var ?array<string, JoinAvailability> filter, empty for any match => its numbers, only during a refresh */
	private ?array $refreshedAvailabilities = null;

	/** @var ObjectSet<Closure() : void> */
	private readonly ObjectSet $changeHooks;

	public function __construct(
		private readonly JoinAvailabilityProvider $provider,
		private readonly TaskScheduler $scheduler,
		private readonly int $intervalSeconds = self::DEFAULT_INTERVAL_SECONDS
	){
		if($intervalSeconds < 1){
			throw new InvalidArgumentException("Interval must be at least 1 second, got $intervalSeconds");
		}

		$this->changeHooks = new ObjectSet();
		$provider->getChangeHooks()->add($this->scheduleRefresh(...));
	}

	public function getAvailability(?string $filter) : JoinAvailability{
		if($this->refreshedAvailabilities === null){
			return $this->provider->getAvailability($filter);
		}

		return $this->refreshedAvailabilities[$filter ?? ""] ??= $this->provider->getAvailability($filter);
	}

	public function getChangeHooks() : ObjectSet{
		return $this->changeHooks;
	}

	private function scheduleRefresh() : void{
		if($this->refreshScheduled){
			return;
		}

		$this->refreshScheduled = true;
		$this->scheduler->scheduleDelayedTask(new ClosureTask($this->refresh(...)), $this->intervalSeconds * Server::TARGET_TICKS_PER_SECOND);
	}

	private function refresh() : void{
		$this->refreshScheduled = false;
		$this->refreshedAvailabilities = [];

		foreach($this->changeHooks as $hook){
			$hook();
		}

		$this->refreshedAvailabilities = null;
	}
}