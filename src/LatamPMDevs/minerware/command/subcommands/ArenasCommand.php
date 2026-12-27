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
use LatamPMDevs\minerware\command\MinerwareSubCommand;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\Permissions;
use pocketmine\command\CommandSender;
use function count;

final class ArenasCommand extends MinerwareSubCommand {

	public function __construct(Messenger $messenger, private readonly ArenaManager $arenas) {
		parent::__construct($messenger, "arenas", TranslationKeys::COMMAND_ARENAS_DESCRIPTION, Permissions::COMMAND_ARENA);
	}

	/**
	 * @param array<string, mixed> $args
	 */
	public function onRun(CommandSender $sender, string $aliasUsed, array $args) : void {
		$arenas = $this->arenas->getArenas();
		if (count($arenas) === 0) {
			$this->messenger->send($sender, TranslationKeys::ADMIN_NO_ARENAS);
			return;
		}

		foreach ($arenas as $arena) {
			$this->messenger->send($sender, TranslationKeys::ADMIN_ARENA, $arena->createSummary($sender));
		}
	}
}
