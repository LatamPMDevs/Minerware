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

use LatamPMDevs\minerware\libs\_80843e1e7738c073\EnderGames\EnderStyle\Style;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\entity\FloatingTextEntity;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\player\PlayerEquipment;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\LosesInVoid;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use LatamPMDevs\minerware\microgame\PlayerAction;
use pocketmine\block\Block;
use pocketmine\block\Chest;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\Location;
use pocketmine\entity\projectile\Snowball;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\item\VanillaItems;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use function array_rand;

/**
 * Players pile up blocks to reach a platform in the air.
 */
final class NerdPole extends Microgame {
	use LosesInVoid;

	private const GOAL_HEIGHT = 12; //blocks above the platform
	private const SNOWBALL_COUNT = 5;

	private readonly AxisAlignedBB $goal;

	/** @var list<FloatingTextEntity> one over each chest */
	private array $chestTexts = [];

	/** @var array<int, true> entity IDs of the players who took their blocks */
	private array $claimed = [];

	public function __construct(Arena $arena) {
		parent::__construct($arena);
		$minPos = $arena->getMap()->getPlatformMinPos();
		$maxPos = $arena->getMap()->getPlatformMaxPos();
		$goalMin = $minPos->addVector($maxPos->subtractVector($minPos)->divide(2))->add(0, self::GOAL_HEIGHT, 0)->floor();

		$this->goal = new AxisAlignedBB($goalMin->x, $goalMin->y, $goalMin->z, $goalMin->x + 2, $goalMin->y + 1, $goalMin->z + 2);
	}

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_NERD_POLE_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 30;
	}

	public function getAllowedActions() : array {
		return [PlayerAction::PLACE_BLOCKS, PlayerAction::USE_BLOCKS, PlayerAction::ATTACK_PLAYERS];
	}

	protected function getGameMode() : GameMode {
		return GameMode::SURVIVAL;
	}

	protected function buildStage(BlockChanges $stage) : void {
		$this->buildFloor($stage);
		$this->buildChests($stage);
		$this->buildGoal($stage);
	}

	private function buildFloor(BlockChanges $stage) : void {
		$map = $this->arena->getMap();
		$chooseClay = static fn () : Block => VanillaBlocks::STAINED_CLAY()->setColor(self::chooseColor());

		$stage->addGeneratedFill($map->getPlatformMinPos(), $map->getPlatformMaxPos(), $chooseClay);
		foreach ($map->getMiniPlatforms() as $positions) {
			foreach ($positions as $position) {
				$stage->addBlock($position, $chooseClay());
			}
		}
	}

	private static function chooseColor() : DyeColor {
		return DyeColor::cases()[array_rand(DyeColor::cases())];
	}

	/**
	 * Puts a chest on each corner, where players take their blocks.
	 */
	private function buildChests(BlockChanges $stage) : void {
		$minPos = $this->arena->getMap()->getPlatformMinPos();
		$maxPos = $this->arena->getMap()->getPlatformMaxPos();
		$text = $this->renderChestText(null);

		foreach ([$minPos->x, $maxPos->x] as $x) {
			foreach ([[$minPos->z, Facing::SOUTH], [$maxPos->z, Facing::NORTH]] as [$z, $facing]) {
				$position = new Vector3($x, $maxPos->y + 1, $z);
				$chestText = new FloatingTextEntity(Location::fromObject($position->add(0.5, 1.2, 0.5), $this->arena->getWorld()), $text);

				$stage->addBlock($position, VanillaBlocks::CHEST()->setFacing($facing));
				$chestText->spawnToAll();
				$this->chestTexts[] = $chestText;
			}
		}
	}

	private function renderChestText(?Player $viewer) : string {
		return Style::getInstance()->nameTag($this->translator->translate($viewer, TranslationKeys::MICROGAME_NERD_POLE_CHEST_TEXT));
	}

	private function buildGoal(BlockChanges $stage) : void {
		$min = new Vector3($this->goal->minX, $this->goal->minY, $this->goal->minZ);
		$max = new Vector3($this->goal->maxX - 1, $this->goal->maxY - 1, $this->goal->maxZ - 1);

		$stage->addFill($min, $max, VanillaBlocks::GOLD());
	}

	protected function preparePlayer(Player $player) : void {
		$text = $this->renderChestText($player);

		foreach ($this->chestTexts as $chestText) {
			$chestText->setNameTagForPlayer($player, $text);
		}
	}

	protected function update(int $elapsedTicks) : void {
		foreach ($this->getRemainingPlayers() as $player) {
			if ($this->isInGoal($player->getLocation()->subtract(0, 0.001, 0))) {
				$this->cageAsWinner($player);
			}
		}
	}

	private function isInGoal(Vector3 $position) : bool {
		return $this->goal->isVectorInside($position);
	}

	protected function sendSummary(Player $player) : void {
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_NERD_POLE_WON, TranslationKeys::MICROGAME_NERD_POLE_LOST);
	}

	private function giveBlocks(Player $player) : void {
		$wool = VanillaBlocks::WOOL()->setColor(self::chooseColor())->asItem();

		(new PlayerEquipment())
			->setItem(0, $wool->setCount($wool->getMaxStackSize()))
			->setItem(1, VanillaItems::SNOWBALL()->setCount(self::SNOWBALL_COUNT))
			->equip($player);
	}

	public function onBlockPlace(BlockPlaceEvent $event) : void {
		foreach ($event->getTransaction()->getBlocks() as [, , , $block]) {
			if ($this->isInGoal($block->getPosition()->add(0.5, -0.1, 0.5))) {
				$event->cancel(); // nothing can cover it
				return;
			}
		}

		$this->journal->recordTransaction($event->getTransaction());
	}

	public function onDamage(EntityDamageEvent $event) : void {
		if (!$event instanceof EntityDamageByChildEntityEvent || !$event->getChild() instanceof Snowball) {
			$event->cancel();
		}
	}

	/**
	 * @priority HIGH
	 */
	public function onInteract(PlayerInteractEvent $event) : void {
		if (!$event->getBlock() instanceof Chest) {
			return;
		}

		$player = $event->getPlayer();

		$event->cancel();
		if (!isset($this->claimed[$player->getId()])) {
			$this->claimed[$player->getId()] = true;
			$this->giveBlocks($player);
		}
	}
}