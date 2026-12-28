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

use LatamPMDevs\minerware\libs\_70410cd6346d758d\CortexPE\Commando\args\RawStringArgument;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\map\MapManager;
use LatamPMDevs\minerware\command\PlayerSubCommand;
use LatamPMDevs\minerware\join\JoinManager;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\map\MinerwareMap;
use LatamPMDevs\minerware\Permissions;
use pocketmine\player\Player;

/**
 * @extends PlayerSubCommand<array{map?: string}>
 */
final class JoinNpcCommand extends PlayerSubCommand {

	private const ARGUMENT_MAP = "map";

	/**
	 * @param MapManager<MinerwareMap> $maps
	 */
	public function __construct(
		Messenger $messenger,
		private readonly JoinManager $joinManager,
		private readonly MapManager $maps
	) {
		parent::__construct($messenger, "joinnpc", TranslationKeys::COMMAND_JOIN_NPC_DESCRIPTION, Permissions::COMMAND_NPC);
	}

	protected function prepare() : void {
		parent::prepare();
		$this->registerArgument(0, new RawStringArgument(self::ARGUMENT_MAP, true));
	}

	protected function run(Player $player, array $args) : void {
		$mapName = $args[self::ARGUMENT_MAP] ?? null;
		$map = $mapName === null ? null : $this->maps->getMap($mapName);
		if ($mapName !== null && $map === null) {
			$this->messenger->send($player, TranslationKeys::JOIN_MAP_NOT_FOUND);
			return;
		}

		$this->joinManager->createJoinNpc($player->getLocation(), $player->getSkin())->setFilter($map?->getName())->spawnToAll();
		$this->messenger->send($player, TranslationKeys::NPC_JOIN_CREATED);
	}
}