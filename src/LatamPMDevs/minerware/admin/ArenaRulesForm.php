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

use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\gameplay\rule\IntRule;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\jojoe77777\FormAPI\CustomForm;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\ArenaRules;
use LatamPMDevs\minerware\arena\phase\WaitingPhase;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\player\Player;
use function array_map;
use function is_array;
use function is_float;

/**
 * Changes what the game will be like, until it starts. Everyone in the arena is told.
 */
final class ArenaRulesForm {

	public function __construct(private readonly Messenger $messenger) {
	}

	public function send(Player $admin, Arena $arena) : void {
		$form = new CustomForm(function (Player $admin, mixed $data) use ($arena) : void {
			if (is_array($data) && !$arena->isClosed() && $arena->getPhase() instanceof WaitingPhase && self::apply($arena, $data)) {
				$arena->broadcast(TranslationKeys::ADMIN_RULES_CHANGED, system: true);
				$this->messenger->send($admin, TranslationKeys::ADMIN_RULES_SAVED);
			}
		});

		$form->setTitle($this->messenger->renderTitle($admin, TranslationKeys::ADMIN_RULES));

		foreach (self::getRulesByNameKey($arena->getRules()) as $nameKey => $rule) {
			$form->addSlider(
				$this->messenger->render($admin, $nameKey),
				$rule->getMinValue(),
				$rule->getMaxValue(),
				$rule->getStep(),
				$rule->getValue(),
				$rule->getKey()
			);
		}

		$admin->sendForm($form);
	}

	/**
	 * @return array<string, IntRule> language key of its name => rule
	 */
	private static function getRulesByNameKey(ArenaRules $rules) : array {
		return [
			TranslationKeys::ADMIN_RULES_MICROGAMES => $rules->microgameCount,
			TranslationKeys::ADMIN_RULES_STARTING => $rules->startingTimeSeconds,
			TranslationKeys::ADMIN_RULES_MIN_PLAYERS => $rules->minPlayers
		];
	}

	/**
	 * @param array<mixed> $data
	 * @return bool false if the client sent something the form does not allow, and then nothing changes
	 */
	private static function apply(Arena $arena, array $data) : bool {
		$rules = $arena->getRules();
		$oldStartingTimeSeconds = $rules->startingTimeSeconds->getValue();
		$values = array_map(static fn (mixed $value) : mixed => is_float($value) ? (int) $value : $value, $data); // sliders may send 5.0

		try {
			$rules->readValues($values);
		} catch (InvalidArgumentException) {
			return false;
		}

		$phase = $arena->getPhase();
		$startingTimeSeconds = $rules->startingTimeSeconds->getValue();
		if ($startingTimeSeconds !== $oldStartingTimeSeconds && $phase instanceof WaitingPhase && $phase->isCountingDown()) {
			$phase->getCountdown()->start($startingTimeSeconds);
		}

		return true;
	}
}