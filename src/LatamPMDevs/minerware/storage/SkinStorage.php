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

namespace LatamPMDevs\minerware\storage;

use Closure;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\leaderboard\LeaderboardEntry;
use LatamPMDevs\minerware\statistics\LeaderboardFactory;
use LatamPMDevs\minerware\statistics\LeaderboardPeriod;
use LatamPMDevs\minerware\statistics\Statistic;
use Logger;
use pocketmine\entity\Skin;
use pocketmine\player\Player;
use pocketmine\utils\SingletonTrait;
use LatamPMDevs\minerware\libs\_70410cd6346d758d\poggit\libasynql\SqlError;
use function array_keys;
use function count;
use function is_string;
use function time;

/**
 * The skins of the best players, in the database, for their NPCs to wear while they are offline.
 */
final class SkinStorage {
	use SingletonTrait;

	private const COLUMN_UUID = "uuid";
	private const COLUMN_SKIN = "skin";
	private const COLUMN_SAVED_AT = "savedAt";

	private const VARIABLE_SAVED_BEFORE = "savedBefore";
	private const VARIABLE_KEPT_UUIDS = "keptUuids";

	private const MIN_KEPT_SECONDS = 60 * 60; //whoever played on another server may have just become one of the best

	private readonly SkinSerializer $serializer;

	public function __construct(
		private readonly PlayerDatabase $database,
		private readonly PlayerStorage $players,
		private readonly Logger $logger
	) {
		$this->serializer = new SkinSerializer();
	}

	/**
	 * Saves the skin a player wears now. Whoever becomes one of the best has just played, so it is enough to do it then.
	 */
	public function savePlayerSkin(Player $player) : void {
		$this->database->getConnector()->executeGeneric(PlayerSql::SKINS_SET, [
			self::COLUMN_UUID => $player->getUniqueId()->toString(),
			self::COLUMN_SKIN => $this->serializer->serialize($player->getSkin()),
			self::COLUMN_SAVED_AT => time()
		], null, $this->logError(...));
	}

	/**
	 * @param Closure(?Skin) : void $onLoaded receives null if there is no skin
	 */
	public function loadSkin(LeaderboardEntry $entry, Closure $onLoaded) : void {
		if (!$this->database->isConnected()) {
			$onLoaded(null); // it is closing
			return;
		}

		$this->database->getConnector()->executeSelect(PlayerSql::SKINS_GET, [
			self::COLUMN_UUID => $entry->uuid->toString()
		], function (array $rows) use ($onLoaded) : void {
			$skin = $rows[0][self::COLUMN_SKIN] ?? null;
			$onLoaded(is_string($skin) ? $this->serializer->deserialize($skin) : null);
		}, function (SqlError $error) use ($onLoaded) : void {
			$this->logError($error);
			$onLoaded(null);
		});
	}

	/**
	 * Deletes the skins that no NPC can show. If one of the leaderboards can't be read, it deletes nothing.
	 */
	public function deleteUnusedSkins() : void {
		$pendingCount = count(Statistic::cases()) * count(LeaderboardPeriod::cases());
		$uuids = [];
		$onSuccess = function (array $entries) use (&$pendingCount, &$uuids) : void {
			foreach ($entries as $entry) {
				$uuids[$entry->uuid->toString()] = true;
			}
			if (--$pendingCount === 0) {
				$this->deleteSkinsExcept(array_keys($uuids));
			}
		};

		foreach (Statistic::cases() as $statistic) {
			foreach (LeaderboardPeriod::cases() as $period) {
				$this->players->getTopPlayers($statistic, $period, LeaderboardFactory::TOP_NPC_RANKS, $onSuccess, static function () : void {});
			}
		}
	}

	/**
	 * @param list<string> $uuids
	 */
	private function deleteSkinsExcept(array $uuids) : void {
		if (count($uuids) === 0 || !$this->database->isConnected()) { // nobody has played yet, or it is closing
			return;
		}

		$this->database->getConnector()->executeGeneric(PlayerSql::SKINS_DELETE_UNUSED, [
			self::VARIABLE_SAVED_BEFORE => time() - self::MIN_KEPT_SECONDS,
			self::VARIABLE_KEPT_UUIDS => $uuids
		], null, $this->logError(...));
	}

	/**
	 * Without the query, which can have a whole skin in it.
	 */
	private function logError(SqlError $error) : void {
		$this->logger->error("The skins of the best players failed in the database: " . $error->getErrorMessage());
	}
}