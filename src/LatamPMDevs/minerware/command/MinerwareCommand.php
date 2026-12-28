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

namespace LatamPMDevs\minerware\command;

use LatamPMDevs\minerware\libs\_80843e1e7738c073\CortexPE\Commando\BaseCommand;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\editor\MapEditorManager;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\entity\EntityRemovalRequests;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\leaderboard\LeaderboardManager;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\map\MapManager;
use LatamPMDevs\minerware\admin\ArenaAdminForm;
use LatamPMDevs\minerware\arena\ArenaManager;
use LatamPMDevs\minerware\command\subcommands\AdminCommand;
use LatamPMDevs\minerware\command\subcommands\ArenasCommand;
use LatamPMDevs\minerware\command\subcommands\BoardCommand;
use LatamPMDevs\minerware\command\subcommands\CreateMapCommand;
use LatamPMDevs\minerware\command\subcommands\CreditsCommand;
use LatamPMDevs\minerware\command\subcommands\DefaultLanguageCommand;
use LatamPMDevs\minerware\command\subcommands\HelpCommand;
use LatamPMDevs\minerware\command\subcommands\JoinCommand;
use LatamPMDevs\minerware\command\subcommands\JoinNpcCommand;
use LatamPMDevs\minerware\command\subcommands\LanguageCommand;
use LatamPMDevs\minerware\command\subcommands\LeaveCommand;
use LatamPMDevs\minerware\command\subcommands\RemoveNpcCommand;
use LatamPMDevs\minerware\command\subcommands\StartCommand;
use LatamPMDevs\minerware\command\subcommands\StatisticsCommand;
use LatamPMDevs\minerware\command\subcommands\TopNpcCommand;
use LatamPMDevs\minerware\join\JoinManager;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\map\MinerwareMap;
use LatamPMDevs\minerware\Permissions;
use LatamPMDevs\minerware\storage\PlayerStorage;
use pocketmine\command\CommandSender;
use pocketmine\plugin\PluginBase;

final class MinerwareCommand extends BaseCommand {

	/**
	 * @param MapManager<MinerwareMap> $maps
	 */
	public function __construct(
		PluginBase $plugin,
		private readonly Messenger $messenger,
		private readonly ArenaManager $arenas,
		private readonly ArenaAdminForm $adminForm,
		private readonly JoinManager $joinManager,
		private readonly MapManager $maps,
		private readonly MapEditorManager $mapEditors,
		private readonly PlayerStorage $playerStorage,
		private readonly LeaderboardManager $leaderboards,
		private readonly EntityRemovalRequests $removalRequests
	) {
		parent::__construct($plugin, "minerware", $messenger->getTranslator()->translate(null, TranslationKeys::COMMAND_DESCRIPTION));
		$this->setPermission(Permissions::COMMAND);
	}

	protected function prepare() : void {
		$this->registerSubCommand(new AdminCommand($this->messenger, $this->adminForm));
		$this->registerSubCommand(new ArenasCommand($this->messenger, $this->arenas));
		$this->registerSubCommand(new BoardCommand($this->messenger, $this->leaderboards));
		$this->registerSubCommand(new CreateMapCommand(
			$this->messenger,
			$this->mapEditors,
			$this->maps,
			$this->joinManager->getServerLobby(),
			$this->getOwningPlugin()->getLogger()
		));
		$this->registerSubCommand(new CreditsCommand($this->messenger));
		$this->registerSubCommand(new DefaultLanguageCommand($this->messenger));
		$this->registerSubCommand(new HelpCommand($this->messenger));
		$this->registerSubCommand(new JoinCommand($this->messenger, $this->joinManager->getJoinService()));
		$this->registerSubCommand(new LanguageCommand($this->messenger, $this->playerStorage));
		$this->registerSubCommand(new LeaveCommand($this->messenger, $this->arenas));
		$this->registerSubCommand(new JoinNpcCommand($this->messenger, $this->joinManager, $this->maps));
		$this->registerSubCommand(new RemoveNpcCommand($this->messenger, $this->removalRequests));
		$this->registerSubCommand(new StartCommand($this->messenger, $this->arenas));
		$this->registerSubCommand(new StatisticsCommand($this->messenger, $this->playerStorage));
		$this->registerSubCommand(new TopNpcCommand($this->messenger, $this->leaderboards));
	}

	/**
	 * @param array<string, mixed> $args
	 */
	public function onRun(CommandSender $sender, string $aliasUsed, array $args) : void {
		$this->messenger->send($sender, TranslationKeys::COMMAND_NOT_FOUND);
	}
}