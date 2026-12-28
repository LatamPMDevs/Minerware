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

use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\EnderGames\EnderStyle\Tag;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\jojoe77777\FormAPI\SimpleForm;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\MicrogameRegistry;
use LatamPMDevs\minerware\microgame\MicrogameType;
use pocketmine\player\Player;
use function is_int;

/**
 * Picks the microgame that comes next, boss games included.
 */
final class NextMicrogameForm {

	public function __construct(private readonly Messenger $messenger, private readonly MicrogameRegistry $microgames) {
	}

	public function send(Player $admin, Arena $arena) : void {
		$classes = $this->microgames->getAll();
		$form = new SimpleForm(function (Player $admin, mixed $data) use ($arena, $classes) : void {
			$class = is_int($data) ? ($classes[$data] ?? null) : null;
			if ($class !== null && !$arena->isClosed() && ArenaAction::CHOOSE_NEXT->isAvailable($arena)) {
				$arena->getQueue()->setNext($class);
				$this->messenger->send($admin, TranslationKeys::ADMIN_NEXT_CHOSEN, [
					Placeholders::MICROGAME => $this->messenger->getTranslator()->translate($admin, $class::getNameKey())
				]);
			}
		});

		$form->setTitle($this->messenger->renderTitle($admin, TranslationKeys::ADMIN_CHOOSE_NEXT));
		$form->setContent($this->messenger->render($admin, TranslationKeys::ADMIN_NEXT_CONTENT));

		foreach ($classes as $class) {
			$form->addButton($this->messenger->renderButton($admin, $class::getNameKey(), styleTag: $class::getType() === MicrogameType::BOSS ? Tag::ERROR->value : ""));
		}

		$admin->sendForm($form);
	}
}