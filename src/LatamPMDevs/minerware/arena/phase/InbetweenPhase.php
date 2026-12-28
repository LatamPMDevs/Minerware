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

use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\gameplay\Countdown;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use pocketmine\player\Player;
use pocketmine\Server;

/**
 * Tells the players what comes next. The countdown waits while the last microgame is being cleared.
 */
final class InbetweenPhase extends PlayingPhase {

	private const DURATION_SECONDS = 5;
	private const FIRST_COUNT_SECONDS = 3; //left when the next one is announced

	private readonly Countdown $countdown;

	public function __construct(Arena $arena) {
		parent::__construct($arena);
		$this->countdown = (new Countdown())->start(self::DURATION_SECONDS)->setPaused(); // first they see whether they won
	}

	public function getName() : string {
		return "inbetween";
	}

	public function getNameKey() : string {
		return TranslationKeys::TEXT_INBETWEEN;
	}

	public function getCountdown() : Countdown {
		return $this->countdown;
	}

	protected function areMicrogamesOver() : bool {
		return $this->arena->getQueue()->getNext() === null;
	}

	public function tick(int $elapsedTicks) : ?MinerwarePhase {
		$nextPhase = parent::tick($elapsedTicks);
		if ($nextPhase !== null) {
			return $nextPhase;
		}

		$this->countdown->tick();
		if ($elapsedTicks === 0 || $elapsedTicks % Server::TARGET_TICKS_PER_SECOND !== 0) {
			return null;
		}
		$this->countdown->setPaused($this->arena->getBuildTracker()->isBuilding());
		if ($this->countdown->isPaused()) {
			return null;
		}

		$remainingSeconds = $this->countdown->getRemainingSeconds();
		if ($remainingSeconds > self::FIRST_COUNT_SECONDS) {
			return null;
		}

		$next = $this->arena->getQueue()->getNext();
		if ($next === null) {
			return new EndingPhase($this->arena, true);
		}

		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			[$title, $subtitle] = $this->createTitle($player, $remainingSeconds, $next);
			$player->sendTitle($title, $subtitle, self::TITLE_FADE_TICKS, self::TITLE_STAY_TICKS, self::TITLE_FADE_TICKS);
		}

		if ($remainingSeconds === 0) {
			$microgame = $this->arena->getQueue()->takeNext();

			return new IngamePhase($this->arena, new $microgame($this->arena));
		}

		return null;
	}

	/**
	 * @param class-string<Microgame> $next
	 * @return array{string, string} the title and the subtitle
	 */
	private function createTitle(Player $player, int $remainingSeconds, string $next) : array {
		if ($remainingSeconds === 0) {
			return [$this->messenger->render($player, TranslationKeys::GAME_ARENA_GO), ""];
		}

		$replacements = [Placeholders::MICROGAME => $this->translator->translate($player, $next::getNameKey())];
		if ($next::getType() === MicrogameType::BOSS) {
			return [
				$this->messenger->render($player, TranslationKeys::GAME_ARENA_INBETWEEN_BOSS),
				$this->messenger->render($player, TranslationKeys::GAME_ARENA_INBETWEEN_NEXT_BOSS, $replacements)
			];
		}

		return [
			$this->messenger->render($player, TranslationKeys::GAME_ARENA_INBETWEEN_COUNTDOWN, [Placeholders::SECONDS => $remainingSeconds]),
			$this->messenger->render($player, TranslationKeys::GAME_ARENA_INBETWEEN_NEXT, $replacements)
		];
	}
}