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

namespace StandOnGold;

use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\map\MinerwareMap;
use LatamPMDevs\minerware\microgame\LosesInVoid;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use LatamPMDevs\minerware\microgame\PlayerAction;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use function mt_rand;

/**
 * Whoever is on the gold block when the time is over wins. They can push each other off it.
 */
final class StandOnGold extends Microgame {
	use LosesInVoid;

	public const NAME_KEY = "standOnGold.name";
	public const WON_KEY = "standOnGold.won";
	public const LOST_KEY = "standOnGold.lost";

	private ?Vector3 $gold = null;

	public static function getNameKey() : string {
		return self::NAME_KEY;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 10;
	}

	public function getAllowedActions() : array {
		return [PlayerAction::ATTACK_PLAYERS];
	}

	protected function buildStage(BlockChanges $stage) : void {
		$corner = $this->arena->getMap()->getPlatformMinPos();
		$this->gold = $corner->add(mt_rand(0, MinerwareMap::PLATFORM_SIZE - 1), 0, mt_rand(0, MinerwareMap::PLATFORM_SIZE - 1));

		$this->clearMiniPlatforms($stage); // one could cover it
		$stage->addBlock($this->gold, VanillaBlocks::GOLD());
	}

	protected function onTimeUp() : void {
		// Everyone else loses.
		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			if ($this->gold !== null && $player->getPosition()->floor()->down()->equals($this->gold)) {
				$this->markAsWinner($player);
			}
		}
	}

	protected function sendSummary(Player $player) : void {
		$this->sendOutcomeMessage($player, self::WON_KEY, self::LOST_KEY);
	}
}
