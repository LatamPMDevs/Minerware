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

namespace LatamPMDevs\minerware\admin;

use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\item\ItemTag;
use LatamPMDevs\minerware\arena\ArenaManager;
use LatamPMDevs\minerware\item\SpecialItems;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\Permissions;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerItemUseEvent;

/**
 * Opens the admin panel with the item admins have while they wait for a match.
 */
final readonly class AdminPanelListener implements Listener {

	public function __construct(
		private ArenaManager $arenas,
		private ArenaAdminForm $adminForm,
		private Messenger $messenger
	) {
	}

	public function onItemUse(PlayerItemUseEvent $event) : void {
		$player = $event->getPlayer();
		$arena = $this->arenas->getArenaByPlayer($player);
		if ($arena === null || !ItemTag::has($event->getItem(), SpecialItems::TAG_ADMIN_PANEL)) {
			return;
		}

		$event->cancel();
		if ($player->hasPermission(Permissions::COMMAND_ARENA)) {
			$this->adminForm->sendArena($player, $arena);
		} else {
			$this->messenger->send($player, TranslationKeys::TEXT_NO_PERMISSION);
		}
	}
}