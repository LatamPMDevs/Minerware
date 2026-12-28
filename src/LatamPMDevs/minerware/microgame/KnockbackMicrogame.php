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

use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\gameplay\PlayerScores;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\item\SpecialItems;
use LatamPMDevs\minerware\language\Placeholders;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\item\Item;
use pocketmine\player\Player;

/**
 * A microgame where players push each other with a stick, without hurting.
 */
abstract class KnockbackMicrogame extends Microgame {
	use LosesInVoid;

	private const KNOCKBACK_LEVEL = 2;

	/** How many times each one hit someone. */
	private readonly PlayerScores $hits;

	public function __construct(Arena $arena) {
		parent::__construct($arena);
		$this->hits = new PlayerScores();
	}

	/**
	 * The language key of the message that says who hit the most.
	 */
	abstract protected function getTopHitterMessageKey() : string;

	public function getAllowedActions() : array {
		return [PlayerAction::ATTACK_PLAYERS];
	}

	protected function createStick(Player $player) : Item {
		return SpecialItems::POWER_STICK($this->translator->getLanguageOf($player), self::KNOCKBACK_LEVEL);
	}

	protected function sendSummary(Player $player) : void {
		$this->sendTopScorers($player, $this->getTopHitterMessageKey(), Placeholders::HIT_COUNT, $this->hits->getOrderedScores());
	}

	public function onHit(EntityDamageByEntityEvent $event) : void {
		$damager = $event->getDamager();
		if ($damager instanceof Player) {
			$this->hits->addScore($damager);
		}
	}
}