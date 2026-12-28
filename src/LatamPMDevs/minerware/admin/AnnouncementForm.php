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

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\jojoe77777\FormAPI\CustomForm;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\player\Player;
use function is_array;
use function is_string;
use function trim;

/**
 * Writes a message to everyone in the arena.
 */
final class AnnouncementForm {

	private const FIELD_TEXT = "text";

	public function __construct(private readonly Messenger $messenger) {
	}

	public function send(Player $admin, Arena $arena) : void {
		$form = new CustomForm(static function (Player $admin, mixed $data) use ($arena) : void {
			$text = is_array($data) && is_string($data[self::FIELD_TEXT] ?? null) ? trim($data[self::FIELD_TEXT]) : "";
			if ($text !== "" && !$arena->isClosed()) {
				$arena->broadcast(TranslationKeys::ADMIN_ANNOUNCEMENT, [Placeholders::MESSAGE => $text], true);
			}
		});

		$form->setTitle($this->messenger->renderTitle($admin, TranslationKeys::ADMIN_ANNOUNCE));
		$form->addInput($this->messenger->render($admin, TranslationKeys::ADMIN_ANNOUNCE_TEXT), "", null, self::FIELD_TEXT);
		$admin->sendForm($form);
	}
}