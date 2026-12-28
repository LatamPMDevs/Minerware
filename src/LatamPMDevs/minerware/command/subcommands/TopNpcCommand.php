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

use LatamPMDevs\minerware\libs\_80843e1e7738c073\CortexPE\Commando\args\IntegerArgument;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\leaderboard\LeaderboardManager;
use LatamPMDevs\minerware\command\PlayerSubCommand;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\Permissions;
use LatamPMDevs\minerware\statistics\LeaderboardFactory;
use pocketmine\player\Player;

/**
 * @extends PlayerSubCommand<array{rank: int}>
 */
final class TopNpcCommand extends PlayerSubCommand {

	private const ARGUMENT_RANK = "rank";

	public function __construct(Messenger $messenger, private readonly LeaderboardManager $leaderboards) {
		parent::__construct($messenger, "topnpc", TranslationKeys::COMMAND_TOP_NPC_DESCRIPTION, Permissions::COMMAND_NPC);
	}

	protected function prepare() : void {
		parent::prepare();
		$this->registerArgument(0, new IntegerArgument(self::ARGUMENT_RANK));
	}

	protected function run(Player $player, array $args) : void {
		$rank = $args[self::ARGUMENT_RANK];
		if ($rank < 1 || $rank > LeaderboardFactory::TOP_NPC_RANKS) {
			$this->messenger->send($player, TranslationKeys::LEADERBOARD_RANK_INVALID, [Placeholders::MAX => LeaderboardFactory::TOP_NPC_RANKS]);
			return;
		}

		$this->leaderboards->createTopPlayerNpc($player->getLocation())->setRank($rank)->spawnToAll();
		$this->messenger->send($player, TranslationKeys::LEADERBOARD_CREATED);
	}
}