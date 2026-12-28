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

namespace LatamPMDevs\minerware\join;

use LatamPMDevs\minerware\libs\_3ee2649b339416d5\EnderGames\EnderStyle\Style;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\EnderGames\EnderStyle\Surface;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\languages\Translator;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\entity\EntityRemovalRequests;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\entity\JoinEntity;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\entity\JoinEntitySettings;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\JoinAvailability;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\JoinAvailabilityProvider;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\JoinRefusal;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\JoinService;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\JoinSettings;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\LocalAvailabilityProvider;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\LocalMatchmaker;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\sign\JoinSignListener;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\sign\JoinSignSettings;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\StandardRefusal;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\ThrottledAvailabilityProvider;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\lobby\ServerLobby;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\map\MapManager;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\option\JoinPreferences;
use LatamPMDevs\minerware\arena\ArenaFactory;
use LatamPMDevs\minerware\arena\ArenaManager;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\map\MinerwareMap;
use LatamPMDevs\minerware\Permissions;
use LatamPMDevs\minerware\Settings;
use pocketmine\entity\Entity;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;

/**
 * Creates the {@see JoinManager} and what it needs: the join service, the signs and the NPCs.
 */
final class JoinFactory {

	private const SIGN_MARKER = "[mw]";

	private readonly Translator $translator;

	/**
	 * @param MapManager<MinerwareMap> $maps
	 */
	public function __construct(
		private readonly PluginBase $plugin,
		private readonly Settings $settings,
		private readonly Messenger $messenger,
		private readonly ArenaManager $arenas,
		private readonly MapManager $maps,
		private readonly ServerLobby $lobby
	) {
		$this->translator = $messenger->getTranslator();
	}

	public function createJoinManager(ArenaFactory $arenaFactory, EntityRemovalRequests $removalRequests) : JoinManager {
		$logger = $this->plugin->getLogger();
		$matchmaker = (new LocalMatchmaker($this->arenas, $arenaFactory, $logger))->setMaxArenas($this->settings->getMaxArenas());
		$joinSettings = $this->createJoinSettings();
		$joinService = new JoinService($this->arenas, $matchmaker, $this->lobby, $joinSettings, $logger);

		// Counts the matches once for all the signs and NPCs.
		$availabilityProvider = new ThrottledAvailabilityProvider(
			new LocalAvailabilityProvider($this->arenas, $matchmaker, $joinSettings),
			$this->plugin->getScheduler()
		);

		return new JoinManager(
			$this->plugin,
			$this->lobby,
			$joinService,
			$this->createJoinSigns($availabilityProvider, $joinService),
			$this->createJoinNpcSettings($availabilityProvider, $joinService, $removalRequests)
		);
	}

	private function createJoinSettings() : JoinSettings {
		return (new JoinSettings((new JoinMessages($this->messenger))->send(...)))
			->setCooldownSeconds($this->settings->getJoinCooldownSeconds())
			->setPermission(Permissions::JOIN)
			->setFilterParser($this->parseMapName(...));
	}

	private function parseMapName(string $mapName) : JoinPreferences|JoinRefusal {
		$map = $this->maps->getMap($mapName);

		return $map === null ? StandardRefusal::UNKNOWN_OPTION : (new JoinPreferences())->withRequired($map);
	}

	private function createJoinSigns(JoinAvailabilityProvider $availabilityProvider, JoinService $joinService) : JoinSignListener {
		return new JoinSignListener($this->plugin, $availabilityProvider, new JoinSignSettings(
			marker: self::SIGN_MARKER,
			createPermission: Permissions::SIGN_CREATE,
			removePermission: Permissions::SIGN_REMOVE,
			formatLines: $this->formatSignLines(...),
			onUse: static fn (Player $player, ?string $filter) => $joinService->joinWithFilter($player, $filter),
			onNoPermission: function (Player $player) : void {
				$this->messenger->send($player, TranslationKeys::TEXT_NO_PERMISSION);
			}
		));
	}

	/**
	 * @return array{string, string}
	 */
	private function formatSignLines(JoinAvailability $availability) : array {
		$statusKey = $availability->joinable ? TranslationKeys::SIGN_JOINABLE : TranslationKeys::STATUS_FULL;
		$status = $this->translator->translate(null, $statusKey);
		$playing = $this->translator->translate(null, TranslationKeys::STATUS_PLAYING, [Placeholders::PLAYERS => (string) $availability->playerCount]);

		return [
			Style::getInstance()->render($status, Surface::LIGHT),
			Style::getInstance()->render($playing, Surface::LIGHT)
		];
	}

	private function createJoinNpcSettings(
		JoinAvailabilityProvider $availabilityProvider,
		JoinService $joinService,
		EntityRemovalRequests $removalRequests
	) : JoinEntitySettings {
		return new JoinEntitySettings(
			$availabilityProvider,
			static function (Player $player, Entity&JoinEntity $entity) use ($joinService, $removalRequests) : void {
				if (!$removalRequests->handleTap($player, $entity)) {
					$joinService->joinWithFilter($player, $entity->getFilter());
				}
			},
			fn (?Player $viewer, JoinAvailability $availability, ?string $filter) : string => Style::getInstance()->nameTag(
				$this->translator->translate($viewer, TranslationKeys::NPC_JOIN_TITLE) . "\n" .
				$this->translator->translate($viewer, TranslationKeys::STATUS_PLAYING, [Placeholders::PLAYERS => (string) $availability->playerCount]) . "\n" .
				$this->translator->translate($viewer, $availability->joinable ? TranslationKeys::NPC_JOIN_JOINABLE : TranslationKeys::STATUS_FULL)
			)
		);
	}
}