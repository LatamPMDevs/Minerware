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
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena\phase\BasePhase;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\handler\VoidRescueEventHandler;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\player\Player;
use function array_intersect_key;
use function array_pop;
use function array_slice;
use function count;
use function min;

/**
 * From the introduction to the last microgame: the scoreboard shows the scores.
 */
abstract class PlayingPhase extends BasePhase implements MinerwarePhase {

	protected const TITLE_FADE_TICKS = 10;
	protected const TITLE_STAY_TICKS = 10;

	private const TOP_PLAYERS = 5;

	protected readonly Messenger $messenger;

	protected readonly Translator $translator;

	private readonly ArenaEventHandler $eventHandler;

	public function __construct(protected readonly Arena $arena) {
		$this->messenger = $arena->getMessenger();
		$this->translator = $this->messenger->getTranslator();
		$this->eventHandler = new VoidRescueEventHandler($arena);
	}

	public function getEventHandler() : ArenaEventHandler {
		return $this->eventHandler;
	}

	/**
	 * What the scoreboard says is being played.
	 */
	protected function getMicrogameLine(Player $player) : string {
		return $this->translator->translate($player, $this->getNameKey());
	}

	/**
	 * What the scoreboard says about how much is left.
	 */
	protected function getProgressLine(Player $player) : string {
		$queue = $this->arena->getQueue();

		return $this->translator->translate($player, TranslationKeys::SCOREBOARD_PROGRESS, [
			Placeholders::COUNT => min($queue->getStartedCount(), $queue->getNormalCount()),
			Placeholders::MAX => $queue->getNormalCount()
		]);
	}

	public function onPlayerLeave(Player $player) : void {
		$this->arena->broadcastPlayerCount(TranslationKeys::GAME_PLAYER_LEAVE, $player);
	}

	public function tick(int $elapsedTicks) : ?MinerwarePhase {
		if (count($this->arena->getPlayers()->getActivePlayers()) === 1) {
			return new EndingPhase($this->arena, $this->areMicrogamesOver()); // nobody to play against
		}

		return null;
	}

	/**
	 * Whether every microgame has been played.
	 */
	protected function areMicrogamesOver() : bool {
		return false;
	}

	public function createScoreboard() : Closure {
		$scores = $this->arena->getScores()->getOrderedScores();

		return fn (Player $player) : array => [
			$this->translator->translate($player, TranslationKeys::SCOREBOARD_SCORES),
			...$this->createScoreLines($player, $scores),
			Tag::DIM->value,
			$this->translator->translate($player, TranslationKeys::SCOREBOARD_MICROGAME),
			$this->getMicrogameLine($player),
			$this->getProgressLine($player)
		];
	}

	/**
	 * The best players. Whoever is not one of them sees themself in the last line.
	 *
	 * @param array<int, int> $scores player entity ID => points, the best first
	 * @return list<string>
	 */
	private function createScoreLines(Player $viewer, array $scores) : array {
		$players = $this->arena->getPlayers()->getActivePlayers();
		$scores = array_intersect_key($scores, $players);
		$shown = array_slice($scores, 0, self::TOP_PLAYERS, true);
		$viewerId = $viewer->getId();
		$lines = [];

		if (isset($scores[$viewerId]) && !isset($shown[$viewerId])) {
			array_pop($shown);
			$shown[$viewerId] = $scores[$viewerId];
		}
		foreach ($shown as $playerId => $points) {
			$lines[] = $this->translator->translate($viewer, $playerId === $viewerId ? TranslationKeys::SCOREBOARD_OWN_SCORE : TranslationKeys::SCOREBOARD_SCORE, [
				Placeholders::POINTS => $points,
				Placeholders::PLAYER => $players[$playerId]->getName()
			]);
		}

		return $lines;
	}
}