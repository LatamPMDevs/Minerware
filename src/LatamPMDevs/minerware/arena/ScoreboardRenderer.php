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

namespace LatamPMDevs\minerware\arena;

use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\EnderGames\EnderStyle\Style;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\EnderGames\EnderStyle\Surface;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\EnderGames\EnderStyle\Tag;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\jackmd\scorefactory\ScoreFactory;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\player\Player;
use WeakMap;
use function array_map;
use function array_slice;

/**
 * Draws the scoreboard of an arena's players. ScoreFactory only sends the lines that changed.
 */
final class ScoreboardRenderer {

	private const MAX_LINES = 15;

	/** @var WeakMap<Player, true> those who see it. ScoreFactory also remembers the ones who disconnected */
	private WeakMap $viewers;

	public function __construct(
		private readonly Messenger $messenger,
		private readonly string $serverIp
	) {
		$this->viewers = new WeakMap();
	}

	public function update(Arena $arena) : void {
		$createLines = $arena->getPhase()->createScoreboard();

		foreach ($arena->getPlayers()->getActivePlayers() as $player) {
			if ($createLines === null) {
				$this->remove($player);
				continue;
			}

			if (!isset($this->viewers[$player])) {
				$this->viewers[$player] = true;
				ScoreFactory::setObjective($player, $this->messenger->render($player, TranslationKeys::SCOREBOARD_TITLE));
				ScoreFactory::sendObjective($player);
			}

			$serverIpLine = $this->messenger->getTranslator()->translate($player, TranslationKeys::SCOREBOARD_SERVER_IP, [Placeholders::IP => $this->serverIp]);
			ScoreFactory::setScoreLines($player, array_map(
				static fn (string $line) : string => Style::getInstance()->render($line, Surface::DARK),
				array_slice([...$createLines($player), Tag::ERROR->value, $serverIpLine], 0, self::MAX_LINES)
			));
			ScoreFactory::sendLines($player);
		}
	}

	public function remove(Player $player) : void {
		if (!isset($this->viewers[$player])) {
			return;
		}

		unset($this->viewers[$player]);
		if ($player->isConnected()) {
			ScoreFactory::removeObjective($player, true);
		}
	}
}