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

namespace LatamPMDevs\minerware\command\subcommands;

use LatamPMDevs\minerware\arena\ArenaManager;
use LatamPMDevs\minerware\arena\phase\WaitingPhase;
use LatamPMDevs\minerware\command\PlayerSubCommand;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\Permissions;
use pocketmine\player\Player;

/**
 * @extends PlayerSubCommand<array<string, mixed>>
 */
final class StartCommand extends PlayerSubCommand {

	public function __construct(Messenger $messenger, private readonly ArenaManager $arenas) {
		parent::__construct($messenger, "start", TranslationKeys::COMMAND_START_DESCRIPTION, Permissions::COMMAND_ARENA);
	}

	protected function run(Player $player, array $args) : void {
		$arena = $this->arenas->getArenaByPlayer($player);
		if ($arena === null) {
			$this->messenger->send($player, TranslationKeys::COMMAND_NOT_IN_ARENA);
		} elseif (!$arena->getPhase() instanceof WaitingPhase) {
			$this->messenger->send($player, TranslationKeys::COMMAND_START_ALREADY_STARTED);
		} elseif (!$arena->forceStart()) {
			$this->messenger->send($player, TranslationKeys::GAME_ARENA_NEED_MORE_PLAYERS);
		}
	}
}
