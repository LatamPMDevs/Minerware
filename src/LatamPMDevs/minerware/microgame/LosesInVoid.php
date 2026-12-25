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

namespace LatamPMDevs\minerware\microgame;

use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\player\Player;

/**
 * For microgames where whoever falls off the platform loses, unless they had already won.
 *
 * @phpstan-require-extends Microgame
 */
trait LosesInVoid {

	public function onPlayerFallIntoVoid(EntityDamageEvent $event, Player $player) : void {
		$event->cancel();
		if ($this->isWinner($player)) {
			$this->arena->getCages()->winners->addPlayer($player);
			return;
		}

		$messageKey = $this->isPlaying($player) ? $this->getFallMessageKey() : null;

		$this->cageAsLoser($player);
		if ($messageKey !== null) {
			$this->messenger->sendPlain($player, $messageKey);
		}
	}

	/**
	 * The language key of the message sent to a player who fell, or null to send none.
	 */
	protected function getFallMessageKey() : ?string {
		return TranslationKeys::MICROGAME_FELL_OFF_PLATFORM;
	}
}
