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

namespace LatamPMDevs\minerware\map;

use Closure;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\EnderGames\EnderStyle\Style;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\editor\EditorTool;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\editor\MapEditorSession;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\lobby\ServerLobby;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\map\MapManager;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\world\SpawnPoint;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\world\template\WorldTemplateException;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use Logger;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\World;
use function count;

/**
 * Sets up a map with one tool in the hotbar for each thing it needs.
 */
final class MinerwareMapEditorSession extends MapEditorSession {

	private const PLATFORM_SLOT = 0;
	private const WINNERS_CAGE_SLOT = 1;
	private const LOSERS_CAGE_SLOT = 2;
	private const SPAWN_SLOT = 3;
	private const EXIT_SLOT = 7;
	private const SAVE_SLOT = 8;

	/** @var list<Vector3> none, one or the two opposite corners of the platform */
	private array $platformCorners = [];

	private ?Vector3 $winnersCage = null;

	private ?Vector3 $losersCage = null;

	/** @var list<SpawnPoint> */
	private array $spawns = [];

	/**
	 * @param MapManager<MinerwareMap> $maps
	 */
	public function __construct(
		Player $player,
		World $world,
		ServerLobby $lobby,
		private readonly MapManager $maps,
		private readonly Messenger $messenger,
		private readonly Logger $logger
	) {
		parent::__construct($player, $world, $lobby);
	}

	protected function onOpen() : void {
		$limeDye = VanillaItems::DYE()->setColor(DyeColor::LIME);
		$redDye = VanillaItems::DYE()->setColor(DyeColor::RED);

		$this->addBlockTool(self::PLATFORM_SLOT, VanillaItems::BLAZE_ROD(), TranslationKeys::EDITOR_TOOL_PLATFORM, $this->addPlatformCorner(...));
		$this->addBlockTool(self::WINNERS_CAGE_SLOT, $limeDye, TranslationKeys::EDITOR_TOOL_WINNERS_CAGE, $this->setWinnersCage(...));
		$this->addBlockTool(self::LOSERS_CAGE_SLOT, $redDye, TranslationKeys::EDITOR_TOOL_LOSERS_CAGE, $this->setLosersCage(...));
		$this->addUseTool(self::SPAWN_SLOT, VanillaItems::COMPASS(), TranslationKeys::EDITOR_TOOL_SPAWN, $this->addSpawn(...));
		$this->addUseTool(self::EXIT_SLOT, VanillaBlocks::BED()->setColor(DyeColor::RED)->asItem(), TranslationKeys::EDITOR_TOOL_EXIT, $this->close(...));
		$this->addUseTool(self::SAVE_SLOT, VanillaItems::EMERALD(), TranslationKeys::EDITOR_TOOL_SAVE, $this->save(...));

		$this->messenger->send($this->player, TranslationKeys::EDITOR_OPENED);
	}

	/**
	 * Adds a tool that does something with the block it breaks.
	 *
	 * @param non-empty-string $nameKey
	 * @param Closure(Vector3) : void $onBlockBreak
	 */
	private function addBlockTool(int $slot, Item $item, string $nameKey, Closure $onBlockBreak) : void {
		$this->registerTool(new EditorTool(
			$nameKey,
			$slot,
			$this->nameItem($item, $nameKey),
			onBlockBreak: static fn (BlockBreakEvent $event) => $onBlockBreak($event->getBlock()->getPosition()->asVector3())
		));
	}

	/**
	 * Adds a tool that does something when it is used, wherever the player looks.
	 *
	 * @param non-empty-string $nameKey
	 * @param Closure() : void $onUse
	 */
	private function addUseTool(int $slot, Item $item, string $nameKey, Closure $onUse) : void {
		$this->registerTool(new EditorTool($nameKey, $slot, $this->nameItem($item, $nameKey), onUse: static fn (PlayerItemUseEvent $event) => $onUse()));
	}

	private function nameItem(Item $item, string $nameKey) : Item {
		return $item->setCustomName(Style::getInstance()->itemName($this->messenger->getTranslator()->translate($this->player, $nameKey)));
	}

	private function addPlatformCorner(Vector3 $position) : void {
		if (count($this->platformCorners) === 2) {
			$this->platformCorners = []; // they are choosing them again
		}

		$this->platformCorners[] = $position;
		if (count($this->platformCorners) === 1) {
			$this->messenger->send($this->player, TranslationKeys::EDITOR_PLATFORM_FIRST_CORNER);
		} elseif (MinerwareMap::isPlatform(...$this->platformCorners)) {
			$this->messenger->send($this->player, TranslationKeys::EDITOR_PLATFORM_SET);
		} else {
			$this->platformCorners = [];
			$this->messenger->send($this->player, TranslationKeys::EDITOR_PLATFORM_INVALID, [Placeholders::SIZE => MinerwareMap::PLATFORM_SIZE]);
		}
	}

	private function setWinnersCage(Vector3 $position) : void {
		$this->winnersCage = $position;
		$this->messenger->send($this->player, TranslationKeys::EDITOR_WINNERS_CAGE_SET);
	}

	private function setLosersCage(Vector3 $position) : void {
		$this->losersCage = $position;
		$this->messenger->send($this->player, TranslationKeys::EDITOR_LOSERS_CAGE_SET);
	}

	private function addSpawn() : void {
		$this->spawns[] = SpawnPoint::fromVector3($this->player->getPosition());
		$this->messenger->send($this->player, TranslationKeys::EDITOR_SPAWN_ADDED, [Placeholders::COUNT => count($this->spawns)]);
	}

	private function save() : void {
		if (count($this->platformCorners) !== 2 || $this->winnersCage === null || $this->losersCage === null || count($this->spawns) === 0) {
			$this->messenger->send($this->player, TranslationKeys::EDITOR_INCOMPLETE);
			return;
		}

		$name = $this->world->getDisplayName();
		try {
			$this->maps->validateName($name);
		} catch (WorldTemplateException) {
			$this->messenger->send($this->player, TranslationKeys::EDITOR_INVALID_NAME, [Placeholders::WORLD => $name]);
			return;
		}

		try {
			$this->closeAndSaveMap($this->maps, new MinerwareMap(
				$name,
				$this->platformCorners[0],
				$this->platformCorners[1],
				$this->spawns,
				$this->winnersCage,
				$this->losersCage
			));
			$this->messenger->send($this->player, TranslationKeys::EDITOR_SAVED);
		} catch (WorldTemplateException $e) {
			$this->logger->error("Could not save the map $name: " . $e->getMessage());
			$this->messenger->send($this->player, TranslationKeys::EDITOR_SAVE_ERROR);
		}
	}
}