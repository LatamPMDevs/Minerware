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

namespace LatamPMDevs\minerware\microgame\normal;

use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\LosesInVoid;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use pocketmine\event\player\PlayerToggleSneakEvent;
use pocketmine\math\Vector3;
use pocketmine\player\Player;

/**
 * Whoever stands up loses.
 */
final class Sneaking extends Microgame {
	use LosesInVoid;

	private const GRACE_SECONDS = 1; //to start sneaking

	private float $totalDistance = 0.0; //blocks, all the players together

	/** @var array<int, Vector3> player entity ID => where they were at the last tick */
	private array $lastPositions = [];

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_SNEAKING_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 12;
	}

	protected function buildStage(BlockChanges $stage) : void {
		$this->clearMiniPlatforms($stage);
	}

	protected function preparePlayer(Player $player) : void {
		$this->sendStartTitle($player, TranslationKeys::MICROGAME_SNEAKING_START);
	}

	protected function update(int $elapsedTicks) : void {
		$mustSneak = $this->mustSneak();

		foreach ($this->getRemainingPlayers() as $player) {
			if ($mustSneak && !$player->isSneaking()) {
				$this->cageAsLoser($player);
				continue;
			}

			$position = $player->getPosition()->asVector3();
			$this->totalDistance += $position->distance($this->lastPositions[$player->getId()] ?? $position);
			$this->lastPositions[$player->getId()] = $position;
		}
	}

	private function mustSneak() : bool {
		return $this->getRemainingSeconds() <= $this->getDurationSeconds() - self::GRACE_SECONDS;
	}

	protected function onTimeUp() : void {
		$this->finishWithSurvivors();
	}

	protected function sendSummary(Player $player) : void {
		$this->messenger->sendPlain($player, TranslationKeys::MICROGAME_SNEAKING_TOTAL, [Placeholders::DISTANCE => (int) $this->totalDistance]);
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_SNEAKING_WON, TranslationKeys::MICROGAME_SNEAKING_LOST);
	}

	/**
	 * @priority HIGH
	 */
	public function onToggleSneak(PlayerToggleSneakEvent $event) : void {
		$player = $event->getPlayer();
		if ($this->mustSneak() && !$event->isSneaking() && $this->isPlaying($player)) {
			$this->cageAsLoser($player);
		}
	}
}
