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

namespace LatamPMDevs\minerware\join;

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\JoinRefusal;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\JoinResult;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\StandardRefusal;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\player\Player;
use function ceil;

final class JoinMessages {

	public function __construct(private readonly Messenger $messenger) {
	}

	/**
	 * Tells a player how their attempt to join went. Says nothing if it took them to a match, since they can see it.
	 */
	public function send(Player $player, JoinResult|JoinRefusal $result, float $cooldownSeconds = 0.0) : void {
		$key = self::getKey($result);
		if ($key !== null) {
			$this->messenger->send($player, $key, [Placeholders::SECONDS => (int) ceil($cooldownSeconds)]);
		}
	}

	private static function getKey(JoinResult|JoinRefusal $result) : ?string {
		return match ($result) {
			JoinResult::JOINED,
			JoinResult::SPECTATING,
			JoinResult::TRANSFERRED => null,
			JoinResult::SEARCHING => TranslationKeys::JOIN_SEARCHING,
			StandardRefusal::SEARCH_CANCELLED => TranslationKeys::JOIN_SEARCH_CANCELLED,
			StandardRefusal::SEARCH_TIMED_OUT => TranslationKeys::JOIN_SEARCH_TIMED_OUT,
			JoinResult::ALREADY_IN_ARENA => TranslationKeys::JOIN_ALREADY_IN_ARENA,
			StandardRefusal::NO_ARENA_AVAILABLE => TranslationKeys::JOIN_NO_MAPS,
			StandardRefusal::UNKNOWN_OPTION => TranslationKeys::JOIN_MAP_NOT_FOUND,
			StandardRefusal::ARENA_FULL,
			StandardRefusal::ARENA_NOT_JOINABLE,
			StandardRefusal::PARTY_TOO_LARGE,
			StandardRefusal::NOT_ACCEPTING_JOINS => TranslationKeys::JOIN_FULL,
			StandardRefusal::COOLDOWN => TranslationKeys::JOIN_COOLDOWN,
			StandardRefusal::CODE_NOT_FOUND,
			StandardRefusal::NOT_SPECTATABLE,
			StandardRefusal::NO_PERMISSION,
			StandardRefusal::NOT_PARTY_LEADER,
			StandardRefusal::PARTY_MEMBER_NO_PERMISSION => TranslationKeys::JOIN_DENIED,
			default => TranslationKeys::JOIN_ERROR
		};
	}
}