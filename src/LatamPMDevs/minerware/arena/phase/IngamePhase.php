<?php

/*
 *  ███╗   ███╗██╗███╗   ██╗███████╗██████╗ ██╗    ██╗ █████╗ ██████╗ ███████╗
 *  ████╗ ████║██║████╗  ██║██╔════╝██╔══██╗██║    ██║██╔══██╗██╔══██╗██╔════╝
 *  ██╔████╔██║██║██╔██╗ ██║█████╗  ██████╔╝██║ █╗ ██║███████║██████╔╝█████╗
 *  ██║╚██╔╝██║██║██║╚██╗██║██╔══╝  ██╔══██╗██║███╗██║██╔══██║██╔══██╗██╔══╝
 *  ██║ ╚═╝ ██║██║██║ ╚████║███████╗██║  ██║╚███╔███╔╝██║  ██║██║  ██║███████╗
 *  ╚═╝     ╚═╝╚═╝╚═╝  ╚═══╝╚══════╝╚═╝  ╚═╝ ╚══╝╚══╝ ╚═╝  ╚═╝╚═╝  ╚═╝╚══════╝
 *
 * A game written in PHP for PocketMine-MP software.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author LatamPMDevs
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\arena\phase;

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\arena\ArenaEventHandler;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\arena\phase\PhasePolicy;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\gameplay\Countdown;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use pocketmine\player\GameMode;
use pocketmine\player\Player;

/**
 * Plays one microgame. Leaving this phase, for whatever reason, is what ends it: its winners get their points and the
 * arena is left ready for the next one.
 */
final class IngamePhase extends PlayingPhase {

	public function __construct(
		Arena $arena,
		private readonly Microgame $microgame
	) {
		parent::__construct($arena);
	}

	public function getName() : string {
		return "ingame";
	}

	public function getNameKey() : string {
		return TranslationKeys::TEXT_PHASE_INGAME;
	}

	public function getMicrogame() : Microgame {
		return $this->microgame;
	}

	public function getCountdown() : Countdown {
		return $this->microgame->getCountdown();
	}

	/**
	 * The microgame itself, so it only gets the events of this arena.
	 */
	public function getEventHandler() : ArenaEventHandler {
		return $this->microgame;
	}

	/**
	 * Nothing can be done while blocks are being written, because they would replace the ones players change.
	 */
	public function getPolicy() : PhasePolicy {
		return $this->arena->getBuildTracker()->isBuilding() ? PhasePolicy::LOCKED() : $this->microgame->getPolicy();
	}

	public function start() : void {
		$this->microgame->start();
	}

	public function tick(int $elapsedTicks) : ?MinerwarePhase {
		$nextPhase = parent::tick($elapsedTicks);
		if ($nextPhase !== null) {
			return $nextPhase;
		}

		if (!$this->arena->getBuildTracker()->isBuilding()) {
			$this->microgame->tick();
		}

		return $this->microgame->isFinished() ? new InbetweenPhase($this->arena) : null;
	}

	public function onPlayerLeave(Player $player) : void {
		$this->microgame->onPlayerLeave($player);
		parent::onPlayerLeave($player);
	}

	public function stop() : void {
		if (!$this->arena->getLifecycle()->isOpen()) { // it is closing: this microgame does not count
			$this->microgame->end();
			return;
		}

		$this->microgame->sendResults();
		$this->givePoints();
		$this->microgame->end();
		$this->clearArena();
	}

	private function givePoints() : void {
		foreach ($this->microgame->getWinners() as $winner) {
			$this->arena->getScores()->addScore($winner, $this->microgame->getRewardPoints());
		}
	}

	private function clearArena() : void {
		$cages = $this->arena->getCages();

		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			$this->arena->resetPlayer($player, GameMode::ADVENTURE);
			if ($cages->contains($player)) {
				$player->teleport($this->arena->selectSpawn($player));
			}
		}
		foreach ($this->arena->getWorld()->getEntities() as $entity) {
			if (!$entity instanceof Player) {
				$entity->flagForDespawn();
			}
		}

		$cages->reset();
	}

	protected function getMicrogameLine(Player $player) : string {
		return $this->translator->translate($player, TranslationKeys::SCOREBOARD_MICROGAME_NAME, [
			Placeholders::MICROGAME => $this->translator->translate($player, $this->microgame::getNameKey())
		]);
	}

	protected function getProgressLine(Player $player) : string {
		if ($this->microgame::getType() === MicrogameType::BOSS) {
			return $this->translator->translate($player, TranslationKeys::SCOREBOARD_BOSS_PROGRESS);
		}

		return parent::getProgressLine($player);
	}
}