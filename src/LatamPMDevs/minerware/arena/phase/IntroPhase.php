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

use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\gameplay\Countdown;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\Server;

/**
 * Welcomes the players and tells them what the match is about, once, before the first microgame.
 */
final class IntroPhase extends PlayingPhase {

	private const DURATION_SECONDS = 6;
	private const CREDITS_TICK = Server::TARGET_TICKS_PER_SECOND;
	private const WIN_THE_MOST_TICK = 5 * Server::TARGET_TICKS_PER_SECOND;

	private readonly Countdown $countdown;

	public function __construct(Arena $arena) {
		parent::__construct($arena);
		$this->countdown = (new Countdown())->start(self::DURATION_SECONDS);
	}

	public function getName() : string {
		return "intro";
	}

	public function getNameKey() : string {
		return TranslationKeys::TEXT_INBETWEEN;
	}

	public function getCountdown() : Countdown {
		return $this->countdown;
	}

	public function tick(int $elapsedTicks) : ?MinerwarePhase {
		$nextPhase = parent::tick($elapsedTicks);
		if ($nextPhase !== null) {
			return $nextPhase;
		}

		if ($elapsedTicks === self::CREDITS_TICK) {
			$this->sendTitle(TranslationKeys::GAME_NAME, TranslationKeys::GAME_ARENA_INTRO_CREDITS);
		} elseif ($elapsedTicks === self::WIN_THE_MOST_TICK) {
			$this->sendTitle(null, TranslationKeys::GAME_ARENA_INTRO_WIN_THE_MOST);
		}

		return $this->countdown->tick() ? new InbetweenPhase($this->arena) : null;
	}

	private function sendTitle(?string $titleKey, string $subtitleKey) : void {
		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			$title = $titleKey === null ? " " : $this->messenger->render($player, $titleKey);

			$player->sendTitle($title, $this->messenger->render($player, $subtitleKey), self::TITLE_FADE_TICKS, self::TITLE_STAY_TICKS, self::TITLE_FADE_TICKS);
		}
	}
}