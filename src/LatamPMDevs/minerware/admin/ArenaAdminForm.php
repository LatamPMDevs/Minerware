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

use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\jojoe77777\FormAPI\SimpleForm;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\ArenaManager;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameRegistry;
use pocketmine\player\Player;
use function count;
use function gmdate;
use function is_int;
use function is_string;

/**
 * Lets admins look at the running arenas and act on them.
 */
final class ArenaAdminForm {

	private const CLOCK_FORMAT = "i:s"; //minutes and seconds left, for gmdate()

	private readonly ArenaRulesForm $rulesForm;

	private readonly NextMicrogameForm $nextMicrogameForm;

	private readonly AnnouncementForm $announcementForm;

	private readonly KickForm $kickForm;

	public function __construct(
		private readonly ArenaManager $arenas,
		MicrogameRegistry $microgames,
		private readonly Messenger $messenger
	) {
		$this->rulesForm = new ArenaRulesForm($messenger);
		$this->nextMicrogameForm = new NextMicrogameForm($messenger, $microgames);
		$this->announcementForm = new AnnouncementForm($messenger);
		$this->kickForm = new KickForm($messenger);
	}

	public function sendList(Player $admin) : void {
		$arenas = $this->arenas->getArenas();
		$form = new SimpleForm(function (Player $admin, mixed $data) use ($arenas) : void {
			if (is_int($data) && isset($arenas[$data]) && !$arenas[$data]->isClosed()) {
				$this->sendArena($admin, $arenas[$data]);
			}
		});

		$form->setTitle($this->messenger->renderTitle($admin, TranslationKeys::ADMIN_TITLE));
		if (count($arenas) === 0) {
			$form->setContent($this->messenger->render($admin, TranslationKeys::ADMIN_NO_ARENAS));
		}

		foreach ($arenas as $arena) {
			$form->addButton($this->messenger->renderButton($admin, TranslationKeys::ADMIN_ARENA, $arena->createSummary($admin)));
		}
		$form->addButton($this->messenger->renderButton($admin, TranslationKeys::TEXT_CLOSE));

		$admin->sendForm($form);
	}

	public function sendArena(Player $admin, Arena $arena) : void {
		$summary = $arena->createSummary($admin);
		$microgame = $arena->getCurrentMicrogame();
		$form = new SimpleForm(function (Player $admin, mixed $data) use ($arena) : void {
			$action = is_string($data) ? ArenaAction::tryFrom($data) : null;
			if ($action !== null && !$arena->isClosed() && $action->isAvailable($arena)) {
				$this->run($action, $admin, $arena);
			}
		});

		$form->setTitle($this->messenger->renderTitle($admin, TranslationKeys::ADMIN_ARENA_TITLE, $summary));
		$form->setContent($this->messenger->render($admin, TranslationKeys::ADMIN_ARENA_INFO, $summary + [
			Placeholders::MIN => $arena->getRules()->minPlayers->getValue(),
			Placeholders::TIME => gmdate(self::CLOCK_FORMAT, $arena->getPhase()->getCountdown()->getRemainingSeconds()),
			Placeholders::MICROGAME => $this->getMicrogameName($admin, $microgame === null ? null : $microgame::class),
			Placeholders::NEXT => $this->getMicrogameName($admin, $arena->getQueue()->getNext())
		]));

		foreach (ArenaAction::cases() as $action) {
			if ($action->isAvailable($arena)) {
				$form->addButton($this->messenger->renderButton($admin, $action->getNameKey()), label: $action->value);
			}
		}

		$admin->sendForm($form);
	}

	/**
	 * @param ?class-string<Microgame> $microgame
	 */
	private function getMicrogameName(Player $admin, ?string $microgame) : string {
		return $microgame === null ? "-" : $this->messenger->getTranslator()->translate($admin, $microgame::getNameKey());
	}

	private function run(ArenaAction $action, Player $admin, Arena $arena) : void {
		match ($action) {
			ArenaAction::START => $arena->forceStart(),
			ArenaAction::PAUSE => $arena->getPhase()->getCountdown()->start($arena->getRules()->startingTimeSeconds->getValue())->setPaused(), // back to the maximum
			ArenaAction::RESUME => $arena->getPhase()->getCountdown()->setPaused(false),
			ArenaAction::CHANGE_RULES => $this->rulesForm->send($admin, $arena),
			ArenaAction::SKIP_MICROGAME => $arena->skipMicrogame(),
			ArenaAction::CHOOSE_NEXT => $this->nextMicrogameForm->send($admin, $arena),
			ArenaAction::ANNOUNCE => $this->announcementForm->send($admin, $arena),
			ArenaAction::KICK => $this->kickForm->send($admin, $arena),
			ArenaAction::CLOSE => $arena->close(),
			ArenaAction::BACK => $this->sendList($admin)
		};
	}
}