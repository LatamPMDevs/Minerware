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

use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\leaderboard\LeaderboardManager;
use LatamPMDevs\minerware\command\args\LeaderboardPeriodArgument;
use LatamPMDevs\minerware\command\args\StatisticArgument;
use LatamPMDevs\minerware\command\PlayerSubCommand;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\Permissions;
use LatamPMDevs\minerware\statistics\LeaderboardFactory;
use LatamPMDevs\minerware\statistics\LeaderboardPeriod;
use LatamPMDevs\minerware\statistics\Statistic;
use pocketmine\player\Player;

/**
 * @extends PlayerSubCommand<array{statistic?: Statistic, period?: LeaderboardPeriod}>
 */
final class BoardCommand extends PlayerSubCommand {

	private const ARGUMENT_STATISTIC = "statistic";
	private const ARGUMENT_PERIOD = "period";

	public function __construct(Messenger $messenger, private readonly LeaderboardManager $leaderboards) {
		parent::__construct($messenger, "board", TranslationKeys::COMMAND_BOARD_DESCRIPTION, Permissions::COMMAND_NPC);
	}

	protected function prepare() : void {
		parent::prepare();
		$this->registerArgument(0, new StatisticArgument(self::ARGUMENT_STATISTIC, true));
		$this->registerArgument(1, new LeaderboardPeriodArgument(self::ARGUMENT_PERIOD, true));
	}

	protected function run(Player $player, array $args) : void {
		$name = LeaderboardFactory::getName(
			$args[self::ARGUMENT_STATISTIC] ?? Statistic::WINS,
			$args[self::ARGUMENT_PERIOD] ?? LeaderboardPeriod::ALL_TIME
		);

		$this->leaderboards->createText($player->getLocation(), $name)->spawnToAll();
		$this->messenger->send($player, TranslationKeys::LEADERBOARD_CREATED);
	}
}