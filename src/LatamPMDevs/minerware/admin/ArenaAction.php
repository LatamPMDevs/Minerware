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

use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\phase\EndingPhase;
use LatamPMDevs\minerware\arena\phase\IngamePhase;
use LatamPMDevs\minerware\arena\phase\WaitingPhase;
use LatamPMDevs\minerware\language\TranslationKeys;

/**
 * A button of the arena screen, in the order they are shown.
 */
enum ArenaAction : string {
	case START = "start";
	case PAUSE = "pause";
	case RESUME = "resume";
	case CHANGE_RULES = "rules";
	case SKIP_MICROGAME = "skip";
	case CHOOSE_NEXT = "next";
	case ANNOUNCE = "announce";
	case KICK = "kick";
	case CLOSE = "close";
	case BACK = "back";

	public function getNameKey() : string {
		return match ($this) {
			self::START => TranslationKeys::ADMIN_FORCE_START,
			self::PAUSE => TranslationKeys::ADMIN_PAUSE,
			self::RESUME => TranslationKeys::ADMIN_RESUME,
			self::CHANGE_RULES => TranslationKeys::ADMIN_RULES,
			self::SKIP_MICROGAME => TranslationKeys::ADMIN_SKIP,
			self::CHOOSE_NEXT => TranslationKeys::ADMIN_CHOOSE_NEXT,
			self::ANNOUNCE => TranslationKeys::ADMIN_ANNOUNCE,
			self::KICK => TranslationKeys::ADMIN_KICK,
			self::CLOSE => TranslationKeys::ADMIN_CLOSE_ARENA,
			self::BACK => TranslationKeys::ADMIN_BACK
		};
	}

	/**
	 * Whether it makes sense in the state the arena is in.
	 */
	public function isAvailable(Arena $arena) : bool {
		$phase = $arena->getPhase();

		return match ($this) {
			self::START => $phase instanceof WaitingPhase && $phase->isCountingDown(),
			self::PAUSE => $phase instanceof WaitingPhase && $phase->isCountingDown() && !$phase->getCountdown()->isPaused(),
			self::RESUME => $phase instanceof WaitingPhase && $phase->getCountdown()->isPaused(),
			self::CHANGE_RULES => $phase instanceof WaitingPhase,
			self::SKIP_MICROGAME => $phase instanceof IngamePhase,
			self::CHOOSE_NEXT => !$phase instanceof EndingPhase && $arena->getQueue()->getNext() !== null,
			self::ANNOUNCE, self::KICK, self::CLOSE, self::BACK => true
		};
	}
}
