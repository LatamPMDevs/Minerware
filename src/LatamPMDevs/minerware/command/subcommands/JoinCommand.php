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

use LatamPMDevs\minerware\libs\_a163523cd99fda48\CortexPE\Commando\args\RawStringArgument;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\JoinService;
use LatamPMDevs\minerware\command\PlayerSubCommand;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\Permissions;
use pocketmine\player\Player;

/**
 * @extends PlayerSubCommand<array{map?: string}>
 */
final class JoinCommand extends PlayerSubCommand {

	private const ARGUMENT_MAP = "map";

	public function __construct(Messenger $messenger, private readonly JoinService $joinService) {
		parent::__construct($messenger, "join", TranslationKeys::COMMAND_JOIN_DESCRIPTION, Permissions::COMMAND_JOIN);
	}

	protected function prepare() : void {
		parent::prepare();
		$this->registerArgument(0, new RawStringArgument(self::ARGUMENT_MAP, true));
	}

	protected function run(Player $player, array $args) : void {
		$this->joinService->joinWithFilter($player, $args[self::ARGUMENT_MAP] ?? null);
	}
}