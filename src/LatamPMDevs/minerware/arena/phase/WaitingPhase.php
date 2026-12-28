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

use Closure;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\EnderGames\EnderStyle\Tag;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\languages\Translator;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena\ArenaEventHandler;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena\phase\WaitingPhase as LudusWaitingPhase;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\handler\VoidRescueEventHandler;
use LatamPMDevs\minerware\arena\stage\StageJournal;
use LatamPMDevs\minerware\language\DurationFormatter;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\player\Player;
use function count;

/**
 * Until there are enough players, and the countdown to the first microgame.
 *
 * @extends LudusWaitingPhase<Arena>
 */
final class WaitingPhase extends LudusWaitingPhase implements MinerwarePhase {

	private const FULL_ARENA_COUNTDOWN_SECONDS = 15;

	private readonly Messenger $messenger;

	private readonly Translator $translator;

	private readonly ArenaEventHandler $eventHandler;

	/** What is only there until the match starts. */
	private readonly StageJournal $journal;

	public function __construct(Arena $arena) {
		parent::__construct($arena);
		$this->messenger = $arena->getMessenger();
		$this->translator = $this->messenger->getTranslator();
		$this->eventHandler = new VoidRescueEventHandler($arena);
		$this->journal = new StageJournal($arena->getWorld(), $arena->getBuildTracker());
	}

	public function getNameKey() : string {
		return $this->isCountingDown() ? TranslationKeys::TEXT_PHASE_STARTING : TranslationKeys::TEXT_PHASE_WAITING;
	}

	public function getEventHandler() : ArenaEventHandler {
		return $this->eventHandler;
	}

	public function getMinPlayers() : int {
		return $this->arena->getRules()->minPlayers->getValue();
	}

	public function getCountdownSeconds() : int {
		return $this->arena->getRules()->startingTimeSeconds->getValue();
	}

	public function getFullCountdownSeconds() : int {
		return self::FULL_ARENA_COUNTDOWN_SECONDS;
	}

	public function start() : void {
		$this->arena->getWalls()->raise($this->journal);
	}

	public function stop() : void {
		$this->journal->restore();
	}

	protected function createNextPhase() : IntroPhase {
		$this->showSeconds(0);
		$this->arena->startMatch();

		return new IntroPhase($this->arena);
	}

	public function onPlayerJoin(Player $player) : void {
		$this->arena->broadcastPlayerCount(TranslationKeys::GAME_PLAYER_JOIN, $player);
	}

	public function onPlayerLeave(Player $player) : void {
		$this->arena->broadcastPlayerCount(TranslationKeys::GAME_PLAYER_LEAVE, $player);
	}

	protected function onWaitingSecond() : void {
		$this->sendTip(TranslationKeys::GAME_ARENA_NEED_MORE_PLAYERS);
	}

	protected function onPausedSecond() : void {
		$this->sendTip(TranslationKeys::GAME_ARENA_COUNTDOWN_PAUSED);
		$this->showSeconds($this->getCountdown()->getRemainingSeconds());
	}

	protected function onCountdownSecond(int $remainingSeconds) : void {
		$this->showSeconds($remainingSeconds);
	}

	protected function onCountdownShorten() : void {
		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			$this->messenger->sendPlain($player, TranslationKeys::GAME_ARENA_STARTING_FULL, [
				Placeholders::TIME => DurationFormatter::format(self::FULL_ARENA_COUNTDOWN_SECONDS, $this->translator, $player)
			]);
		}
	}

	protected function onCountdownCancel() : void {
		$this->arena->broadcast(TranslationKeys::GAME_ARENA_COUNT_CANCELLED);
	}

	private function sendTip(string $key) : void {
		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			$player->sendTip($this->messenger->render($player, $key));
		}
	}

	private function showSeconds(int $seconds) : void {
		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			$player->getXpManager()->setXpAndProgress($seconds, 0);
		}
	}

	public function createScoreboard() : Closure {
		$translator = $this->translator;
		$map = $this->arena->getMap()->getName();
		$playerCount = count($this->arena->getPlayers()->getActivePlayers());

		return static fn (Player $player) : array => [
			$translator->translate($player, TranslationKeys::SCOREBOARD_MAP),
			$translator->translate($player, TranslationKeys::SCOREBOARD_MAP_NAME, [Placeholders::MAP => $map]),
			Tag::OK->value,
			$translator->translate($player, TranslationKeys::SCOREBOARD_PLAYERS),
			$translator->translate($player, TranslationKeys::SCOREBOARD_PLAYER_COUNT, [
				Placeholders::COUNT => $playerCount,
				Placeholders::MAX => Arena::MAX_PLAYERS
			])
		];
	}
}