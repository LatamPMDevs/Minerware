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

use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\CortexPE\Commando\args\RawStringArgument;
use LatamPMDevs\minerware\command\MinerwareSubCommand;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\Permissions;
use LatamPMDevs\minerware\statistics\PlayerStatistics;
use LatamPMDevs\minerware\statistics\StatisticsView;
use LatamPMDevs\minerware\storage\PlayerData;
use LatamPMDevs\minerware\storage\PlayerStorage;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use function strcasecmp;

final class StatisticsCommand extends MinerwareSubCommand {

	private const ARGUMENT_USER = "user";

	public function __construct(Messenger $messenger, private readonly PlayerStorage $storage) {
		parent::__construct($messenger, "statistics", TranslationKeys::COMMAND_STATISTICS_DESCRIPTION, Permissions::COMMAND_STATISTICS, ["stats"]);
	}

	protected function prepare() : void {
		$this->registerArgument(0, new RawStringArgument(self::ARGUMENT_USER, true));
	}

	/**
	 * @param array{user?: string} $args
	 */
	public function onRun(CommandSender $sender, string $aliasUsed, array $args) : void {
		$user = $args[self::ARGUMENT_USER] ?? ($sender instanceof Player ? $sender->getName() : null);
		if ($user === null) {
			$this->messenger->send($sender, TranslationKeys::COMMAND_STATISTICS_NO_USER_PROVIDED);
			return;
		}

		$isOwn = $sender instanceof Player && strcasecmp($sender->getName(), $user) === 0;
		$onSuccess = function (?PlayerData $data) use ($sender, $user, $isOwn) : void {
			if ($sender instanceof Player && !$sender->isOnline()) {
				return;
			}

			if ($data === null && $isOwn) {
				$data = new PlayerData($sender->getName(), new PlayerStatistics()); // only they see zeros if they have never played
			}
			if ($data === null) {
				$this->messenger->send($sender, TranslationKeys::COMMAND_STATISTICS_NOT_FOUND, [Placeholders::USER => $user]);
			} else {
				(new StatisticsView($this->messenger))->show($sender, $data);
			}
		};
		$onError = function () use ($sender) : void {
			if (!$sender instanceof Player || $sender->isOnline()) {
				$this->messenger->send($sender, TranslationKeys::COMMAND_STATISTICS_ERROR);
			}
		};

		if ($isOwn) {
			$this->storage->getPlayerData($sender->getUniqueId(), $onSuccess, $onError);
		} else {
			$this->storage->getPlayerDataByName($user, $onSuccess, $onError);
		}
	}
}