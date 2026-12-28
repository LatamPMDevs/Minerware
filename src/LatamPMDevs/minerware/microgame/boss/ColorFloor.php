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

namespace LatamPMDevs\minerware\microgame\boss;

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\gameplay\PlayerScores;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\item\ItemTag;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\player\PlayerEquipment;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\PlayableArea;
use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\entity\ColorMissile;
use LatamPMDevs\minerware\item\SpecialItems;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\microgame\element\PaintedFloor;
use LatamPMDevs\minerware\microgame\element\PlayerColors;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameType;
use LatamPMDevs\minerware\microgame\PlayerAction;
use LatamPMDevs\minerware\microgame\ReturnsFromVoid;
use pocketmine\block\StainedHardenedClay;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\entity\projectile\SplashPotion;
use pocketmine\event\entity\ProjectileHitEvent;
use pocketmine\event\entity\ProjectileLaunchEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\item\Hoe;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\world\sound\ThrowSound;
use function array_filter;
use function array_key_first;
use function array_values;
use function count;

/**
 * Each player spreads their color over the floor.
 */
final class ColorFloor extends Microgame {
	use ReturnsFromVoid;

	private const COLOR_MISSILE_COUNT = 2;

	private const WARNING_COOLDOWN_TICKS = 2 * Server::TARGET_TICKS_PER_SECOND;

	private const PLACE_MESSAGE_KEYS = [
		1 => TranslationKeys::MICROGAME_COLOR_FLOOR_TOP1,
		2 => TranslationKeys::MICROGAME_COLOR_FLOOR_TOP2,
		3 => TranslationKeys::MICROGAME_COLOR_FLOOR_TOP3
	];

	private readonly PlayerColors $colors;

	private readonly PaintedFloor $floor;

	/** How many blocks each player had when the time was up. */
	private readonly PlayerScores $scores;

	/** @var array<int, int> entity ID => elapsed ticks */
	private array $lastWarningTicks = [];

	/** @var array<int, non-empty-array<int, Player>> place => players by entity ID, once the time is up */
	private array $places = [];

	public function __construct(Arena $arena) {
		parent::__construct($arena);
		$this->colors = new PlayerColors(array_values(array_filter(
			DyeColor::cases(),
			static fn (DyeColor $color) : bool => $color !== DyeColor::WHITE // the floor is white
		)));
		$this->floor = new PaintedFloor();
		$this->scores = new PlayerScores();
	}

	public static function getNameKey() : string {
		return TranslationKeys::MICROGAME_COLOR_FLOOR_NAME;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::BOSS;
	}

	public function getDurationSeconds() : int {
		return 60;
	}

	public function getAllowedActions() : array {
		return [PlayerAction::USE_BLOCKS];
	}

	protected function createPlayableArea() : PlayableArea {
		$map = $this->arena->getMap();

		return PlayableArea::cuboid($map->getPlatformMinPos(), $map->getPlatformMaxPos());
	}

	protected function getGameMode() : GameMode {
		return GameMode::SURVIVAL;
	}

	protected function buildStage(BlockChanges $stage) : void {
		$map = $this->arena->getMap();

		$this->clearMiniPlatforms($stage);
		$stage->addFill($map->getPlatformMinPos(), $map->getPlatformMaxPos(), VanillaBlocks::STAINED_CLAY());
	}

	protected function preparePlayer(Player $player) : void {
		$language = $this->translator->getLanguageOf($player);

		(new PlayerEquipment())
			->setItem(0, SpecialItems::COLORIZER_HOE($language))
			->setItem(1, SpecialItems::COLOR_MISSILE($language, self::COLOR_MISSILE_COUNT))
			->setItem(8, SpecialItems::COLOR_CLAY($language, $this->colors->assignColor($player)))
			->equip($player);
	}

	protected function prepareSurroundings() : void {
		$this->arena->getWalls()->raise($this->journal);
	}

	protected function update(int $elapsedTicks) : void {
		if ($this->floor->isFull()) {
			$this->endWithTopPlayers();
		}
	}

	protected function onTimeUp() : void {
		$this->endWithTopPlayers();
	}

	/**
	 * Whoever has one of the three highest scores wins, unless they have no blocks.
	 */
	private function endWithTopPlayers() : void {
		$players = $this->arena->getPlayers()->getActivePlayers();

		foreach ($players as $player) {
			$coloredBlockCount = $this->countColoredBlocks($player);
			if ($coloredBlockCount > 0) {
				$this->scores->setScore($player, $coloredBlockCount);
			}
		}
		$this->places = $this->scores->getPlaces($players, count(self::PLACE_MESSAGE_KEYS));

		foreach ($this->places as $placed) {
			foreach ($placed as $player) {
				$this->markAsWinner($player);
			}
		}

		$this->finish();
	}

	protected function sendSummary(Player $player) : void {
		$this->sendOutcomeMessage($player, TranslationKeys::MICROGAME_COLOR_FLOOR_WON, TranslationKeys::MICROGAME_COLOR_FLOOR_LOST, [
			Placeholders::COLORED_BLOCK_COUNT => $this->countColoredBlocks($player)
		]);
		$this->messenger->sendPlain($player, TranslationKeys::MICROGAME_COLOR_FLOOR_TOP, [Placeholders::WINNER_COUNT => count($this->getWinners())]);

		foreach ($this->places as $place => $placed) {
			$this->messenger->sendPlain($player, self::PLACE_MESSAGE_KEYS[$place], [
				Placeholders::PLAYERS => $this->messenger->joinNames($player, $placed),
				Placeholders::COUNT => $this->scores->getScore($placed[array_key_first($placed)])
			]);
		}
	}

	public function onPlayerLeave(Player $player) : void {
		parent::onPlayerLeave($player);
		$this->colors->removePlayer($player); // a missile of theirs may still be in the air
	}

	private function countColoredBlocks(Player $player) : int {
		$color = $this->colors->getColor($player);

		return $color === null ? 0 : $this->floor->getBlockCount($color);
	}

	/**
	 * @priority HIGH
	 */
	public function onInteract(PlayerInteractEvent $event) : void {
		$player = $event->getPlayer();
		$block = $event->getBlock();
		$color = $this->colors->getColor($player);
		if ($color === null || !$event->getItem() instanceof Hoe || !$block instanceof StainedHardenedClay) {
			return;
		}

		if ($block->getColor() !== DyeColor::WHITE && $block->getColor() !== $color) {
			$this->sendWarning($player, TranslationKeys::MICROGAME_COLOR_FLOOR_ONLY_MISSILE);
		} elseif ($this->countColoredBlocks($player) > 0 && !PaintedFloor::isNextToColor($block, $color)) {
			$this->sendWarning($player, TranslationKeys::MICROGAME_COLOR_FLOOR_NEXT_TO);
		} else {
			$this->floor->paint($block, $color);
		}
	}

	/**
	 * Says why a block can't be colored, but not every time: the client keeps interacting while the button is held.
	 */
	private function sendWarning(Player $player, string $key) : void {
		$elapsedTicks = $this->getElapsedTicks();
		$lastWarningTick = $this->lastWarningTicks[$player->getId()] ?? null;
		if ($lastWarningTick !== null && $elapsedTicks - $lastWarningTick < self::WARNING_COOLDOWN_TICKS) {
			return;
		}

		$this->lastWarningTicks[$player->getId()] = $elapsedTicks;
		$this->messenger->sendPlain($player, $key);
	}

	/**
	 * The missile is a potion that colors the floor instead of splashing.
	 *
	 * @priority HIGH
	 */
	public function onLaunch(ProjectileLaunchEvent $event) : void {
		$projectile = $event->getEntity();
		$player = $projectile->getOwningEntity();
		if (!$projectile instanceof SplashPotion || !$player instanceof Player || $this->colors->getColor($player) === null) {
			return;
		}

		$item = $player->getInventory()->getItemInHand();
		if (!ItemTag::has($item, SpecialItems::TAG_COLOR_MISSILE)) {
			return;
		}

		$missile = new ColorMissile($projectile->getLocation(), $player, $projectile->getPotionType());

		$event->cancel();

		$missile->setMotion($projectile->getMotion());
		$missile->spawnToAll();

		$this->arena->getWorld()->addSound($player->getLocation(), new ThrowSound());

		$item->pop();
		$player->getInventory()->setItemInHand($item);
	}

	/**
	 * @priority HIGH
	 */
	public function onProjectileHit(ProjectileHitEvent $event) : void {
		$projectile = $event->getEntity();
		$player = $projectile->getOwningEntity();
		$color = $player instanceof Player ? $this->colors->getColor($player) : null;
		if ($color === null || !$projectile instanceof ColorMissile) {
			return;
		}

		$position = $event->getRayTraceResult()->getHitVector();
		$position->y = $this->arena->getMap()->getPlatformMinPos()->y; // also when it hits a player
		$block = $this->arena->getWorld()->getBlock($position);

		$area = $this->getPlayableArea();
		foreach ([$block, ...$block->getHorizontalSides()] as $target) {
			if ($area->containsBlock($target->getPosition())) {
				$this->floor->paint($target, $color);
			}
		}
	}
}