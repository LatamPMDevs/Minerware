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

use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\entity\JoinEntitySettings;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\entity\JoinNpc;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\JoinListener;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\JoinService;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\join\sign\JoinSignListener;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\lobby\ServerLobby;
use LatamPMDevs\minerware\Minerware;
use pocketmine\entity\Location;
use pocketmine\entity\Skin;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\SingletonTrait;

/**
 * The ways into a match: the service that finds one, and the signs and NPCs that use it.
 */
final class JoinManager {
	use SingletonTrait;

	private const JOIN_NPC_SAVE_ID = "minerware:join_npc";

	/**
	 * @internal used by {@see JoinFactory}
	 */
	public function __construct(
		private readonly PluginBase $plugin,
		private readonly ServerLobby $serverLobby,
		private readonly JoinService $joinService,
		private readonly JoinSignListener $joinSigns,
		private readonly JoinEntitySettings $joinNpcSettings
	) {
	}

	/**
	 * @internal used by {@see Minerware}
	 */
	public function enable() : void {
		JoinNpc::register(self::JOIN_NPC_SAVE_ID, fn () : JoinEntitySettings => $this->joinNpcSettings);

		$playAgainListener = new PlayAgainListener($this->plugin->getScheduler(), $this->joinService);
		$this->plugin->getServer()->getPluginManager()->registerEvents($playAgainListener, $this->plugin);

		(new JoinListener($this->plugin, $this->joinService))->enable();
		$this->joinSigns->enable();
	}

	/**
	 * @internal used by {@see Minerware}
	 */
	public function disable() : void {
		$this->joinSigns->disable();
	}

	/**
	 * Creates an NPC that takes players to a match. Call `spawnToAll()` on it to place it.
	 */
	public function createJoinNpc(Location $location, Skin $skin) : JoinNpc {
		return new JoinNpc($location, $skin, $this->joinNpcSettings);
	}

	public function getJoinService() : JoinService {
		return $this->joinService;
	}

	/**
	 * Where players go when they leave a match.
	 */
	public function getServerLobby() : ServerLobby {
		return $this->serverLobby;
	}
}