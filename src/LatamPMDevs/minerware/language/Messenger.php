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

namespace LatamPMDevs\minerware\language;

use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\EnderGames\EnderStyle\Style;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\EnderGames\EnderStyle\Surface;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\EnderGames\EnderStyle\TextFitter;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\EnderGames\EnderStyle\Theme;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\languages\Translator;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\SingletonTrait;
use function array_map;
use function implode;

/**
 * Says things to people in their language and with the style of the server.
 *
 * @phpstan-type Replacements array<string, bool|float|int|string>
 */
final class Messenger {
	use SingletonTrait;

	private const BUTTON_LINE_LENGTH = 34; //characters, without an icon

	public function __construct(private readonly Translator $translator) {
	}

	public function getTranslator() : Translator {
		return $this->translator;
	}

	/**
	 * Changes the colors and the prefix of every text.
	 *
	 * @param array<mixed> $theme what {@see Theme::fromArray()} reads
	 */
	public function setTheme(array $theme) : void {
		Style::setInstance(new Style(Theme::fromArray($theme), $this->translator->getPlugin()->getLogger()));
	}

	/**
	 * A chat line with the prefix of the server: answers to commands and menus.
	 *
	 * @param Replacements $replacements placeholder => text
	 */
	public function send(CommandSender $to, string $key, array $replacements = []) : void {
		$to->sendMessage(Style::getInstance()->chat($this->translator->translate($to, $key, $replacements)));
	}

	/**
	 * A chat line without the prefix: what happens in the game.
	 *
	 * @param Replacements $replacements placeholder => text
	 */
	public function sendPlain(CommandSender $to, string $key, array $replacements = []) : void {
		$to->sendMessage($this->render($to, $key, $replacements));
	}

	/**
	 * The text ready to show over the game: titles, tips and popups.
	 *
	 * @param Replacements $replacements placeholder => text
	 */
	public function render(?CommandSender $to, string $key, array $replacements = []) : string {
		return Style::getInstance()->render($this->translator->translate($to, $key, $replacements), Surface::DARK);
	}

	/**
	 * The title of a form.
	 *
	 * @param Replacements $replacements placeholder => text
	 */
	public function renderTitle(CommandSender $to, string $key, array $replacements = []) : string {
		return Style::getInstance()->plain($this->translator->translate($to, $key, $replacements));
	}

	/**
	 * The text of a form's button, in as many lines as it needs.
	 *
	 * @param Replacements $replacements placeholder => text
	 */
	public function renderButton(CommandSender $to, string $key, array $replacements = [], string $styleTag = "") : string {
		$text = Style::getInstance()->render($styleTag . $this->translator->translate($to, $key, $replacements), Surface::LIGHT);

		return TextFitter::fit($text, self::BUTTON_LINE_LENGTH);
	}

	/**
	 * Joins the names of the players, for a text that shows them as a value.
	 *
	 * @param array<Player> $players
	 */
	public function joinNames(CommandSender $to, array $players) : string {
		return implode($this->translator->translate($to, TranslationKeys::TEXT_PLAYER_SEPARATOR), array_map(static fn (Player $player) : string => $player->getName(), $players));
	}
}