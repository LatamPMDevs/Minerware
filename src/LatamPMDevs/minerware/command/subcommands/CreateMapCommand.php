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

use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\CortexPE\Commando\args\RawStringArgument;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\editor\MapEditorManager;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\editor\MapEditorRefusal;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\lobby\ServerLobby;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\map\MapManager;
use LatamPMDevs\minerware\command\PlayerSubCommand;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\map\MinerwareMap;
use LatamPMDevs\minerware\map\MinerwareMapEditorSession;
use LatamPMDevs\minerware\Permissions;
use Logger;
use pocketmine\player\Player;

/**
 * @extends PlayerSubCommand<array{world: string}>
 */
final class CreateMapCommand extends PlayerSubCommand {

	private const ARGUMENT_WORLD = "world";

	/**
	 * @param MapManager<MinerwareMap> $maps
	 */
	public function __construct(
		Messenger $messenger,
		private readonly MapEditorManager $mapEditors,
		private readonly MapManager $maps,
		private readonly ServerLobby $lobby,
		private readonly Logger $logger
	) {
		parent::__construct($messenger, "createmap", TranslationKeys::COMMAND_CREATE_MAP_DESCRIPTION, Permissions::COMMAND_MAP);
	}

	protected function prepare() : void {
		parent::prepare();
		$this->registerArgument(0, new RawStringArgument(self::ARGUMENT_WORLD));
	}

	protected function run(Player $player, array $args) : void {
		$worldName = $args[self::ARGUMENT_WORLD];
		$worldManager = $player->getServer()->getWorldManager();
		$world = $worldManager->loadWorld($worldName, true) ? $worldManager->getWorldByName($worldName) : null;
		if ($world === null) {
			$this->messenger->send($player, TranslationKeys::COMMAND_CREATE_MAP_WORLD_NOT_FOUND, [Placeholders::WORLD => $worldName]);
			return;
		}

		$session = new MinerwareMapEditorSession($player, $world, $this->lobby, $this->maps, $this->messenger, $this->logger);
		$refusal = $this->mapEditors->openSession($session);
		if ($refusal !== null) {
			$this->messenger->send($player, match ($refusal) {
				MapEditorRefusal::DEFAULT_WORLD => TranslationKeys::EDITOR_DEFAULT_WORLD,
				MapEditorRefusal::ALREADY_EDITED => TranslationKeys::EDITOR_ALREADY_EDITING,
				MapEditorRefusal::SPAWN_NOT_GENERATED,
				MapEditorRefusal::TELEPORT_CANCELLED => TranslationKeys::EDITOR_CANNOT_ENTER
			});
		}
	}
}