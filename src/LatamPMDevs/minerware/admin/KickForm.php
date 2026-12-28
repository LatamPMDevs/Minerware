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

use LatamPMDevs\minerware\libs\_70410cd6346d758d\jojoe77777\FormAPI\SimpleForm;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\player\Player;
use function array_values;
use function is_int;

/**
 * Takes a player out of the arena.
 */
final class KickForm {

	public function __construct(private readonly Messenger $messenger) {
	}

	public function send(Player $admin, Arena $arena) : void {
		$players = array_values($arena->getPlayers()->getActivePlayers());
		$form = new SimpleForm(static function (Player $admin, mixed $data) use ($arena, $players) : void {
			$target = is_int($data) ? ($players[$data] ?? null) : null;
			if ($target !== null && !$arena->isClosed() && $arena->getPlayers()->contains($target)) {
				$arena->removePlayer($target);
			}
		});

		$form->setTitle($this->messenger->renderTitle($admin, TranslationKeys::ADMIN_KICK));

		foreach ($players as $player) {
			$form->addButton($player->getName());
		}

		$admin->sendForm($form);
	}
}