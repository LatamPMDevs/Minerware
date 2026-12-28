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

use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\gameplay\PlayerScores;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\player\PlayerEquipment;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\item\SpecialItems;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\element\Ore;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use LatamPMDevs\minerware\microgame\PlayerAction;
use LatamPMDevs\minerware\microgame\ReturnsFromVoid;
use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use function array_rand;
use function mt_rand;

/**
 * Players dig through ores until they find the one they were shown.
 */
final class MineOre extends Microgame {
	use ReturnsFromVoid;

	private const ORE_LAYERS = 5;
	private const ORE_CHANCE = 20; //one block in this many is the ore to find

	private const EFFICIENCY_LEVEL = 3;

	private readonly Ore $ore;

	/** How many blocks each player mined. */
	private readonly PlayerScores $minedBlocks;

	public function __construct(Arena $arena) {
		parent::__construct($arena);
		$this->minedBlocks = new PlayerScores();
		$this->ore = Ore::choose();
	}

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_MINE_ORE_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 18;
	}

	public function getAllowedActions() : array {
		return [PlayerAction::BREAK_BLOCKS];
	}

	protected function getGameMode() : GameMode {
		return GameMode::SURVIVAL;
	}

	protected function buildStage(BlockChanges $stage) : void {
		$minPos = $this->arena->getMap()->getPlatformMinPos();
		$maxPos = $this->arena->getMap()->getPlatformMaxPos();
		$ore = $this->ore->getBlock();
		$otherOres = [];

		foreach (Ore::cases() as $case) {
			if ($case !== $this->ore) {
				$otherOres[] = $case->getBlock();
			}
		}

		$stage->addGeneratedFill(
			$minPos->up(),
			$maxPos->up(self::ORE_LAYERS),
			static fn () : Block => mt_rand(1, self::ORE_CHANCE) === 1 ? $ore : $otherOres[array_rand($otherOres)]
		);
		$stage->addFill($minPos->up(self::ORE_LAYERS + 1), $maxPos->up(self::ORE_LAYERS + 1), VanillaBlocks::COBBLESTONE());
	}

	protected function preparePlayer(Player $player) : void {
		$ore = $this->translator->translate($player, $this->ore->getNameKey());

		$this->sendStartTitle($player, TranslationKeys::MICROGAME_MINE_ORE_START, [Placeholders::ORE => $ore]);
		(new PlayerEquipment())
			->setItem(0, SpecialItems::GOD_PICKAXE($this->translator->getLanguageOf($player), self::EFFICIENCY_LEVEL))
			->setItem(8, $this->ore->getBlock()->asItem())
			->equip($player);
	}

	/**
	 * Takes the players out of the ores that appeared around them.
	 */
	protected function onStageBuilt() : void {
		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			$player->teleport($this->arena->getWorld()->getSafeSpawn($player->getPosition()));
		}
	}

	protected function sendSummary(Player $player) : void {
		$this->sendTopScorers(
			$player,
			TranslationKeys::MICROGAME_MINE_ORE_TOP_MINER,
			Placeholders::MINED_BLOCK_COUNT,
			$this->minedBlocks->getOrderedScores(),
			$this->getLosers()
		);
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_MINE_ORE_WON, TranslationKeys::MICROGAME_MINE_ORE_LOST, [
			Placeholders::ORE => $this->translator->translate($player, $this->ore->getNameKey())
		]);
	}

	/**
	 * @priority HIGH
	 */
	public function onBlockBreak(BlockBreakEvent $event) : void {
		$player = $event->getPlayer();
		if (!$this->isPlaying($player)) {
			$event->cancel();
			return;
		}

		$block = $event->getBlock();

		$this->minedBlocks->addScore($player);
		$this->journal->record($block);
		if ($block->hasSameTypeId($this->ore->getBlock())) {
			$this->cageAsWinner($player);
			$this->messenger->sendPlain($player, TranslationKeys::MICROGAME_MINE_ORE_ORE_MINED);
		}

		$event->setDrops([]);
		$event->setXpDropAmount(0);
	}
}