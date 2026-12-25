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

namespace LatamPMDevs\minerware\microgame;

use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\player\Player;
use function count;

/**
 * Tells players how a microgame went, each in their own language. What only that microgame has to say goes between the
 * winners and the outcome.
 */
final class MicrogameResultMessages {

	private const MAX_NAMED_WINNERS = 3;

	private const TITLE_FADE_TICKS = 1;
	private const TITLE_STAY_TICKS = 20;

	public function __construct(
		private readonly Microgame $microgame,
		private readonly Messenger $messenger
	) {
	}

	public function sendWinners(Player $player) : void {
		$name = $this->messenger->getTranslator()->translate($player, $this->microgame::getNameKey());
		$winners = $this->microgame->getWinners();
		$winnerCount = count($winners);
		$playerCount = count($this->microgame->getArena()->getPlayers()->getActivePlayers());

		$player->sendMessage("\n" . $this->messenger->render($player, TranslationKeys::MICROGAME_FINISHED, [Placeholders::MICROGAME => $name]));
		if ($winnerCount === $playerCount) {
			$this->messenger->sendPlain($player, TranslationKeys::MICROGAME_NO_LOSERS);
		} elseif ($winnerCount === 0) {
			$this->messenger->sendPlain($player, TranslationKeys::MICROGAME_NO_WINNERS, [Placeholders::COUNT => $playerCount]);
		} elseif ($winnerCount <= self::MAX_NAMED_WINNERS) {
			$this->messenger->sendPlain($player, TranslationKeys::MICROGAME_WINNERS, [Placeholders::PLAYERS => $this->messenger->joinNames($player, $winners)]);
		} else {
			$this->messenger->sendPlain($player, TranslationKeys::MICROGAME_WINNER_COUNT, [
				Placeholders::WINNER_COUNT => $winnerCount,
				Placeholders::PLAYER_COUNT => $playerCount
			]);
		}
	}

	public function sendOutcome(Player $player) : void {
		if (!$this->microgame->isPlaying($player)) {
			$outcomeKey = $this->microgame->isWinner($player) ? TranslationKeys::MICROGAME_SUCCESS : TranslationKeys::MICROGAME_FAILED;
			$player->sendTitle(" ", $this->messenger->render($player, $outcomeKey), self::TITLE_FADE_TICKS, self::TITLE_STAY_TICKS, self::TITLE_FADE_TICKS);
		}
		if ($this->microgame->getRewardPoints() !== Microgame::DEFAULT_REWARD_POINTS) {
			$this->messenger->sendPlain($player, TranslationKeys::MICROGAME_WORTH, [Placeholders::POINTS => $this->microgame->getRewardPoints()]);
		}
		$player->sendMessage("\n");
	}
}
