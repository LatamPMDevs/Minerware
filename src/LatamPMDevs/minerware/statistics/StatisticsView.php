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

namespace LatamPMDevs\minerware\statistics;

use LatamPMDevs\minerware\libs\_80843e1e7738c073\EnderGames\EnderStyle\Style;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\EnderGames\EnderStyle\Surface;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\EnderGames\EnderStyle\Tag;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\jojoe77777\FormAPI\SimpleForm;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\storage\PlayerData;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use function implode;

/**
 * Shows a player's statistics: as a form to a player, as text to the console.
 */
final class StatisticsView {

	public function __construct(private readonly Messenger $messenger) {
	}

	public function show(CommandSender $to, PlayerData $playerdata) : void {
		$translator = $this->messenger->getTranslator();
		$titleReplacements = [Placeholders::USER => $playerdata->getName()];
		$lines = [];

		foreach (Statistic::cases() as $statistic) {
			$value = $statistic->formatValue($playerdata->getStatistics()->get($statistic), $translator, $to);
			$lines[] = $translator->translate($to, $statistic->getNameKey()) . ": " . Tag::VALUE->value . $value;
		}

		if (!$to instanceof Player) {
			$header = $translator->translate($to, TranslationKeys::TEXT_STATISTICS_HEADER, [
				Placeholders::TITLE => $translator->translate($to, TranslationKeys::TEXT_STATISTICS_USER, $titleReplacements)
			]);
			$to->sendMessage(Style::getInstance()->chat($header . "\n" . implode("\n", $lines)));
			return;
		}

		$form = new SimpleForm(null);

		$form->setTitle($this->messenger->renderTitle($to, TranslationKeys::TEXT_STATISTICS_USER, $titleReplacements));
		$form->setContent(Style::getInstance()->render(implode("\n", $lines), Surface::DARK));
		$form->addButton($this->messenger->renderButton($to, TranslationKeys::TEXT_CLOSE));
		$to->sendForm($form);
	}
}