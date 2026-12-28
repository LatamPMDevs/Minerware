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

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\gameplay\PlayerScores;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\player\PlayerEquipment;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\element\PlayerColors;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use LatamPMDevs\minerware\microgame\PlayerAction;
use LatamPMDevs\minerware\microgame\ReturnsFromVoid;
use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\math\Vector3;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use function max;

/**
 * Whoever piles up enough blocks of their color wins.
 */
final class StackBlocks extends Microgame {
	use ReturnsFromVoid;

	private const STACK_SIZE = 10; //blocks

	private readonly PlayerColors $colors;

	/** Blocks in the highest stack of each player. */
	private readonly PlayerScores $stackSizes;

	public function __construct(Arena $arena) {
		parent::__construct($arena);
		$this->colors = new PlayerColors(DyeColor::cases());
		$this->stackSizes = new PlayerScores();
	}

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_STACK_BLOCKS_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 12;
	}

	public function getAllowedActions() : array {
		return [PlayerAction::PLACE_BLOCKS];
	}

	protected function getGameMode() : GameMode {
		return GameMode::SURVIVAL;
	}

	protected function preparePlayer(Player $player) : void {
		$wool = VanillaBlocks::WOOL()->setColor($this->colors->assignColor($player));

		(new PlayerEquipment())->setItem(0, $wool->asItem()->setCount(self::STACK_SIZE * 2))->equip($player);
	}

	protected function prepareSurroundings() : void {
		$this->arena->getWalls()->raise($this->journal);
	}

	protected function sendSummary(Player $player) : void {
		$this->sendTopScorers($player, TranslationKeys::MICROGAME_STACK_BLOCKS_TOP_STACKER, Placeholders::STACK_COUNT, $this->stackSizes->getOrderedScores());
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_STACK_BLOCKS_WON, TranslationKeys::MICROGAME_STACK_BLOCKS_LOST, [
			Placeholders::STACK_COUNT => $this->isWinner($player) ? $this->stackSizes->getScore($player) : self::STACK_SIZE
		]);
	}

	/**
	 * @priority MONITOR
	 */
	public function onBlockPlace(BlockPlaceEvent $event) : void {
		$this->journal->recordTransaction($event->getTransaction());

		$player = $event->getPlayer();
		$color = $this->colors->getColor($player);
		if ($color === null) {
			return;
		}

		$wool = VanillaBlocks::WOOL()->setColor($color);
		if (!$player->getInventory()->getItemInHand()->getBlock()->isSameState($wool)) {
			return;
		}

		$size = 0;
		foreach ($event->getTransaction()->getBlocks() as [$x, $y, $z, $_]) {
			$size = max($size, $this->countBlocksBelow(new Vector3($x, $y - 1, $z), $wool) + 1);
		}

		$this->stackSizes->setScore($player, max($size, $this->stackSizes->getScore($player)));
		$this->sendProgress($player, $size);
		if ($size >= self::STACK_SIZE) {
			$this->markAsWinner($player);
		}
	}

	/**
	 * Counts how many blocks like this one are in a row, from the position down.
	 */
	private function countBlocksBelow(Vector3 $position, Block $block) : int {
		$count = 0;

		while ($this->arena->getWorld()->getBlock($position)->isSameState($block)) {
			$count++;
			$position = $position->down();
		}

		return $count;
	}

	private function sendProgress(Player $player, int $size) : void {
		$messageKey = match (true) {
			$size < self::STACK_SIZE => TranslationKeys::MICROGAME_STACK_BLOCKS_STACK,
			$size === self::STACK_SIZE => TranslationKeys::MICROGAME_STACK_BLOCKS_SUCCESS,
			$size === self::STACK_SIZE + 1 => TranslationKeys::MICROGAME_STACK_BLOCKS_ENOUGH,
			$size === self::STACK_SIZE + 2 => TranslationKeys::MICROGAME_STACK_BLOCKS_NO_MORE,
			$size === self::STACK_SIZE + 3 => TranslationKeys::MICROGAME_STACK_BLOCKS_NO_MORE_MESSAGES,
			$size === self::STACK_SIZE + 5 => TranslationKeys::MICROGAME_STACK_BLOCKS_PLEASE_STOP,
			$size === self::STACK_SIZE + 6 => TranslationKeys::MICROGAME_STACK_BLOCKS_ALERT,
			$size === self::STACK_SIZE * 2 - 1 => TranslationKeys::MICROGAME_STACK_BLOCKS_BROKE_SYSTEM,
			default => null
		};

		if ($messageKey !== null) {
			$this->messenger->sendPlain($player, $messageKey, [Placeholders::STACKED => $size, Placeholders::STACK_SIZE => self::STACK_SIZE]);
		}
	}
}