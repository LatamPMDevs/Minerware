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

use LatamPMDevs\minerware\libs\_80843e1e7738c073\EnderGames\EnderStyle\Style;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\EnderGames\EnderStyle\Surface;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\EnderGames\EnderStyle\Tag;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\languages\Translator;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\arena\ArenaEventHandler;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\arena\phase\BasePhase;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\gameplay\Countdown;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\handler\VoidRescueEventHandler;
use LatamPMDevs\minerware\item\SpecialItems;
use LatamPMDevs\minerware\join\PlayAgainListener;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\player\Player;
use function array_key_first;
use function count;
use function str_repeat;

/**
 * Shows who won the match, and stays open while {@see PlayAgainListener} finds another one for everyone.
 */
final class EndingPhase extends BasePhase implements MinerwarePhase {

	public const RESULTS_SECONDS = 10;
	public const SEARCH_SECONDS = 5; //to find another match for everyone
	private const CLOSE_SECONDS = self::SEARCH_SECONDS + 1; //after the searches start, so none is left when the arena closes

	private const PLAY_AGAIN_ITEM_SLOT = 7; //hotbar

	private const SEPARATOR_LENGTH = 31; //characters

	private const PLACE_MESSAGE_KEYS = [
		1 => TranslationKeys::GAME_ARENA_TOP1,
		2 => TranslationKeys::GAME_ARENA_TOP2,
		3 => TranslationKeys::GAME_ARENA_TOP3
	];

	private readonly Messenger $messenger;

	private readonly Translator $translator;

	private readonly ArenaEventHandler $eventHandler;

	private readonly Countdown $countdown;

	/**
	 * @param bool $isCompleted false if the match ends early because players left, so nobody wins
	 */
	public function __construct(
		private readonly Arena $arena,
		private readonly bool $isCompleted
	) {
		$this->messenger = $arena->getMessenger();
		$this->translator = $this->messenger->getTranslator();
		$this->eventHandler = new VoidRescueEventHandler($arena);
		$this->countdown = (new Countdown())->start(self::RESULTS_SECONDS + self::CLOSE_SECONDS);
	}

	public function getName() : string {
		return "ending";
	}

	public function getNameKey() : string {
		return TranslationKeys::TEXT_PHASE_ENDING;
	}

	public function getEventHandler() : ArenaEventHandler {
		return $this->eventHandler;
	}

	public function getCountdown() : Countdown {
		return $this->countdown;
	}

	public function start() : void {
		$players = $this->arena->getPlayers()->getActivePlayers();

		if (!$this->isCompleted) {
			$this->arena->broadcast(TranslationKeys::GAME_ARENA_ENDED_EARLY, system: true);
		}

		$places = $this->arena->getScores()->getPlaces($players, count(self::PLACE_MESSAGE_KEYS));
		$winners = $this->isCompleted ? $places[1] ?? [] : [];

		$this->arena->notifyMatchEnd($winners);

		foreach ($players as $player) {
			$language = $this->translator->getLanguageOf($player);

			$this->sendResults($player, $places);
			if (isset($winners[$player->getId()])) {
				$this->messenger->sendPlain($player, TranslationKeys::GAME_ARENA_YOU_WIN);
			}
			$player->getInventory()->setItem(Arena::LEAVE_ITEM_SLOT, SpecialItems::LEAVE_GAME_BED($language));
			$player->getInventory()->setItem(self::PLAY_AGAIN_ITEM_SLOT, SpecialItems::PLAY_AGAIN($language));
		}
	}

	/**
	 * @param array<int, non-empty-array<int, Player>> $places
	 */
	private function sendResults(Player $player, array $places) : void {
		$separator = Style::getInstance()->render(Tag::DIM->value . str_repeat("-", self::SEPARATOR_LENGTH), Surface::DARK);

		$player->sendMessage($separator);
		foreach ($places as $place => $placed) {
			$this->messenger->sendPlain($player, self::PLACE_MESSAGE_KEYS[$place], [
				Placeholders::PLAYERS => $this->messenger->joinNames($player, $placed),
				Placeholders::POINTS => $this->arena->getScores()->getScore($placed[array_key_first($placed)])
			]);
		}
		$player->sendMessage($separator);
	}

	public function tick(int $elapsedTicks) : null {
		if ($this->countdown->tick()) {
			$this->arena->close(); // sends whoever is still here to the lobby
		}

		return null;
	}

	public function createScoreboard() : null {
		return null;
	}
}