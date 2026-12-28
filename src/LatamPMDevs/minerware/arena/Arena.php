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

namespace LatamPMDevs\minerware\arena;

use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\arena\ArenaEventHandler;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\arena\BaseArena;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\gameplay\PlayerScores;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\gameplay\spawn\ShuffledSpawnSelector;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\gameplay\spawn\SpawnSelector;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\lobby\ServerLobby;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\option\JoinProperties;
use LatamPMDevs\minerware\arena\handler\CommonEventHandler;
use LatamPMDevs\minerware\arena\phase\InbetweenPhase;
use LatamPMDevs\minerware\arena\phase\IngamePhase;
use LatamPMDevs\minerware\arena\phase\MinerwarePhase;
use LatamPMDevs\minerware\arena\phase\WaitingPhase;
use LatamPMDevs\minerware\arena\stage\ArenaWalls;
use LatamPMDevs\minerware\arena\stage\BuildTracker;
use LatamPMDevs\minerware\arena\stage\Cages;
use LatamPMDevs\minerware\event\PlayerPreJoinArenaEvent;
use LatamPMDevs\minerware\item\SpecialItems;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\map\MinerwareMap;
use LatamPMDevs\minerware\microgame\Microgame;
use LatamPMDevs\minerware\microgame\MicrogameQueue;
use LatamPMDevs\minerware\Permissions;
use pocketmine\command\CommandSender;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\world\Position;
use pocketmine\world\World;
use Ramsey\Uuid\UuidInterface;
use function count;

/**
 * One match: who is inside, its world and its score. Its phases, in {@see MinerwarePhase}, say what happens and when.
 *
 * @extends BaseArena<MinerwarePhase>
 * @phpstan-import-type Replacements from Messenger
 */
final class Arena extends BaseArena {

	public const MAX_PLAYERS = 12;
	public const MIN_PLAYERS = 2;

	public const LEAVE_ITEM_SLOT = 8; //hotbar
	private const ADMIN_ITEM_SLOT = 4; //hotbar

	private const FORCED_START_SECONDS = 5;

	private readonly ArenaEventHandler $eventHandler;

	private readonly ArenaRules $rules;

	private readonly MicrogameQueue $queue;

	private readonly PlayerScores $scores;

	private readonly ScoreboardRenderer $scoreboard;

	private readonly SpawnSelector $spawnSelector;

	private readonly BuildTracker $buildTracker;

	private readonly ArenaWalls $walls;

	private readonly Cages $cages;

	public function __construct(
		private readonly ArenaServices $services,
		UuidInterface $uniqueId,
		ServerLobby $serverLobby,
		private readonly MinerwareMap $map,
		private readonly World $world
	) {
		parent::__construct($uniqueId, $serverLobby);
		$this->eventHandler = new CommonEventHandler($this);
		$this->queue = MicrogameQueue::create($services->microgames);
		$this->rules = new ArenaRules($services->settings, $this->queue->getNormalCount());
		$this->scores = new PlayerScores();
		$this->scoreboard = new ScoreboardRenderer($services->messenger, $services->settings->getServerIp());
		$this->spawnSelector = new ShuffledSpawnSelector($world, $map->getSpawns());
		$this->buildTracker = new BuildTracker($services->blockWriter);
		$this->walls = new ArenaWalls($map, $world);
		$this->cages = new Cages($this, $map);
	}

	protected function createInitialPhase() : MinerwarePhase {
		return new WaitingPhase($this);
	}

	protected function tick(int $elapsedTicks) : void {
		if ($elapsedTicks % Server::TARGET_TICKS_PER_SECOND === 0) {
			$this->scoreboard->update($this);
		}
	}

	public function getMaxPlayers() : int {
		return self::MAX_PLAYERS;
	}

	public function getJoinProperties() : JoinProperties {
		return parent::getJoinProperties()->setOption($this->map);
	}

	public function getEventHandler() : ArenaEventHandler {
		return $this->eventHandler;
	}

	public function getMessenger() : Messenger {
		return $this->services->messenger;
	}

	public function getWorld() : World {
		return $this->world;
	}

	public function getMap() : MinerwareMap {
		return $this->map;
	}

	public function getRules() : ArenaRules {
		return $this->rules;
	}

	/**
	 * @internal
	 */
	public function getQueue() : MicrogameQueue {
		return $this->queue;
	}

	public function getScores() : PlayerScores {
		return $this->scores;
	}

	/**
	 * @internal
	 */
	public function getBuildTracker() : BuildTracker {
		return $this->buildTracker;
	}

	public function getWalls() : ArenaWalls {
		return $this->walls;
	}

	public function getCages() : Cages {
		return $this->cages;
	}

	/**
	 * Returns the microgame being played, or null between two of them.
	 */
	public function getCurrentMicrogame() : ?Microgame {
		$phase = $this->getPhase();

		return $phase instanceof IngamePhase ? $phase->getMicrogame() : null;
	}

	/**
	 * What the texts for admins say about this arena.
	 *
	 * @internal
	 *
	 * @return Replacements
	 */
	public function createSummary(CommandSender $viewer) : array {
		return [
			Placeholders::ID => $this->getShortId(),
			Placeholders::MAP => $this->map->getName(),
			Placeholders::STATUS => $this->services->messenger->getTranslator()->translate($viewer, $this->getPhase()->getNameKey()),
			Placeholders::PLAYERS => count($this->getPlayers()->getActivePlayers()),
			Placeholders::MAX => self::MAX_PLAYERS
		];
	}

	/**
	 * Sends every player a translated message, each in their own language.
	 *
	 * @param Replacements $replacements
	 * @param bool $system a system message, with the prefix, instead of a line of the game feed
	 */
	public function broadcast(string $key, array $replacements = [], bool $system = false) : void {
		$messenger = $this->services->messenger;

		foreach ($this->getPlayers()->getActivePlayers() as $player) {
			if ($system) {
				$messenger->send($player, $key, $replacements);
			} else {
				$messenger->sendPlain($player, $key, $replacements);
			}
		}
	}

	/**
	 * Tells everyone that a player joined or left, and how many there are now.
	 *
	 * @internal used by the phases
	 */
	public function broadcastPlayerCount(string $key, Player $player) : void {
		$this->broadcast($key, [
			Placeholders::PLAYER => $player->getName(),
			Placeholders::COUNT => count($this->getPlayers()->getActivePlayers()) . "/" . self::MAX_PLAYERS
		]);
	}

	/**
	 * Shortens the countdown to the first microgame, if it has begun and there are still enough players.
	 */
	public function forceStart() : bool {
		$phase = $this->getPhase();

		return $phase instanceof WaitingPhase && $phase->forceStart(self::FORCED_START_SECONDS);
	}

	/**
	 * Ends the current microgame, if there is one, and goes to the next.
	 */
	public function skipMicrogame() : void {
		if ($this->getCurrentMicrogame() !== null) {
			$this->broadcast(TranslationKeys::ADMIN_SKIPPED, system: true);
			$this->setPhase(new InbetweenPhase($this));
		}
	}

	/**
	 * Called when the countdown is over, before the first microgame.
	 *
	 * @internal used by {@see WaitingPhase}
	 */
	public function startMatch() : void {
		foreach ($this->getPlayers()->getActivePlayers() as $player) {
			$this->scores->setScore($player, 0);
		}

		$this->queue->limit($this->rules->microgameCount->getValue());
		$this->notifyMatchStart();
	}

	protected function spawnPlayer(Player $player) : bool {
		(new PlayerPreJoinArenaEvent($this, $player))->call();

		// Leaving another arena resets them, so they are teleported first.
		if (!$player->teleport($this->selectSpawn($player))) {
			return false;
		}

		$language = $this->services->messenger->getTranslator()->getLanguageOf($player);

		$this->resetPlayer($player, GameMode::ADVENTURE);
		$player->getInventory()->setItem(self::LEAVE_ITEM_SLOT, SpecialItems::LEAVE_GAME_BED($language));
		if ($player->hasPermission(Permissions::COMMAND_ARENA)) {
			$player->getInventory()->setItem(self::ADMIN_ITEM_SLOT, SpecialItems::ADMIN_PANEL($language));
		}

		return true;
	}

	/**
	 * Without a rotation, so they keep looking where they were.
	 */
	public function selectSpawn(Player $player) : Position {
		return Position::fromObject($this->spawnSelector->selectSpawn($player), $this->world);
	}

	protected function onPlayerLeave(Player $player, bool $wasSpectator) : void {
		$this->cages->removePlayer($player);
		$this->scores->removePlayer($player);
		$this->scoreboard->remove($player);
	}
}