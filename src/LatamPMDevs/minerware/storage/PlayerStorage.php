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
use DateTimeImmutable;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\leaderboard\LeaderboardEntry;
use LatamPMDevs\minerware\statistics\LeaderboardPeriod;
use LatamPMDevs\minerware\statistics\PlayerStatistics;
use LatamPMDevs\minerware\statistics\Statistic;
use Logger;
use pocketmine\player\Player;
use pocketmine\utils\SingletonTrait;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\poggit\libasynql\SqlError;
use Ramsey\Uuid\Exception\InvalidUuidStringException;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;
use function is_numeric;
use function is_string;

/**
 * The statistics and language choices of the players, in the database. What it is asked for comes later, in a closure.
 * Errors are logged here, so `$onError` is only for telling someone.
 *
 * @phpstan-import-type Row from PlayerDatabase
 */
final class PlayerStorage {
	use SingletonTrait;

	private const COLUMN_UUID = "uuid";
	private const COLUMN_NAME = "name";
	private const COLUMN_DAY = PlayerDatabase::COLUMN_DAY;
	private const COLUMN_LOCALE = "locale";
	private const COLUMN_SCORE = "score";

	private const VARIABLE_FIRST_DAY = "firstDay";
	private const VARIABLE_STATISTIC = "statistic";
	private const VARIABLE_LIMIT = "limit";

	public function __construct(
		private readonly PlayerDatabase $database,
		private readonly Logger $logger
	) {
	}

	/**
	 * Whether it can be asked for anything: not until the plugin is enabled.
	 */
	public function isConnected() : bool {
		return $this->database->isConnected();
	}

	/**
	 * @param ?Closure() : void $onError
	 * @return Closure(SqlError) : void
	 */
	private function createErrorHandler(?Closure $onError = null) : Closure {
		return function (SqlError $error) use ($onError) : void {
			$this->logger->emergency($error->getQuery() . " - " . $error->getErrorMessage());
			if ($onError !== null) {
				$onError();
			}
		};
	}

	/**
	 * Finds the statistics of a player, online or not. Null if they have never played.
	 *
	 * @param Closure(?PlayerData) : void $onSuccess
	 * @param Closure() : void $onError
	 */
	public function getPlayerData(UuidInterface $playerUuid, Closure $onSuccess, Closure $onError) : void {
		$this->database->getConnector()->executeSelect(PlayerSql::PLAYERS_GET, [
			self::COLUMN_UUID => $playerUuid->toString()
		], static function (array $rows) use ($onSuccess) : void {
			$onSuccess(self::parsePlayerData($rows));
		}, $this->createErrorHandler($onError));
	}

	/**
	 * Finds the statistics of whoever has this name, null if nobody does. If several had it, the one who played the most. Capitals
	 * don't matter.
	 *
	 * @param Closure(?PlayerData) : void $onSuccess
	 * @param Closure() : void $onError
	 */
	public function getPlayerDataByName(string $name, Closure $onSuccess, Closure $onError) : void {
		$this->database->getConnector()->executeSelect(PlayerSql::PLAYERS_GET_BY_NAME, [
			self::COLUMN_NAME => $name
		], static function (array $rows) use ($onSuccess) : void {
			$onSuccess(self::parsePlayerData($rows));
		}, $this->createErrorHandler($onError));
	}

	/**
	 * @param array<Row> $rows
	 */
	private static function parsePlayerData(array $rows) : ?PlayerData {
		$name = $rows[0][self::COLUMN_NAME] ?? null;

		return is_string($name) ? new PlayerData($name, PlayerStatistics::fromRow($rows[0])) : null;
	}

	/**
	 * @param Closure(list<LeaderboardEntry>) : void $onSuccess the best first
	 * @param Closure() : void $onError
	 */
	public function getTopPlayers(Statistic $statistic, LeaderboardPeriod $period, int $limit, Closure $onSuccess, Closure $onError) : void {
		$firstDay = $period->getFirstDay(new DateTimeImmutable());
		$variables = [self::VARIABLE_STATISTIC => $statistic->value, self::VARIABLE_LIMIT => $limit];
		$onSelected = static function (array $rows) use ($onSuccess) : void {
			$onSuccess(self::parseLeaderboardEntries($rows));
		};

		if ($firstDay === null) {
			$this->database->getConnector()->executeSelect(PlayerSql::PLAYERS_GET_TOP, $variables, $onSelected, $this->createErrorHandler($onError));
		} else {
			$variables[self::VARIABLE_FIRST_DAY] = $firstDay;
			$this->database->getConnector()->executeSelect(PlayerSql::DAYS_GET_TOP, $variables, $onSelected, $this->createErrorHandler($onError));
		}
	}

	/**
	 * @param array<Row> $rows
	 * @return list<LeaderboardEntry>
	 */
	private static function parseLeaderboardEntries(array $rows) : array {
		$entries = [];

		foreach ($rows as $row) {
			$uuid = $row[self::COLUMN_UUID] ?? null;
			$name = $row[self::COLUMN_NAME] ?? null;
			$score = $row[self::COLUMN_SCORE] ?? null;
			if (!is_string($uuid) || !is_string($name) || !is_numeric($score)) {
				continue;
			}

			try {
				$entries[] = new LeaderboardEntry(Uuid::fromString($uuid), $name, (int) $score);
			} catch (InvalidUuidStringException) {
				continue;
			}
		}

		return $entries;
	}

	/**
	 * @param Closure(int) : void $onSuccess zero if they have never played
	 */
	public function getScore(UuidInterface $playerUuid, Statistic $statistic, LeaderboardPeriod $period, Closure $onSuccess) : void {
		$firstDay = $period->getFirstDay(new DateTimeImmutable());
		$variables = [self::COLUMN_UUID => $playerUuid->toString()];
		$onSelected = static function (array $rows) use ($statistic, $onSuccess) : void {
			$onSuccess(PlayerStatistics::fromRow($rows[0] ?? [])->get($statistic));
		};

		if ($firstDay === null) {
			$this->database->getConnector()->executeSelect(PlayerSql::PLAYERS_GET, $variables, $onSelected, $this->createErrorHandler());
		} else {
			$variables[self::VARIABLE_FIRST_DAY] = $firstDay;
			$this->database->getConnector()->executeSelect(PlayerSql::DAYS_GET_TOTAL, $variables, $onSelected, $this->createErrorHandler());
		}
	}

	/**
	 * Adds what a player did to what they already had.
	 *
	 * @internal used by {@see StatisticsListener}
	 *
	 * @param Closure() : void $onSuccess called after each of the two queries, since either can be the last to finish
	 */
	public function addStatistics(Player $player, PlayerStatistics $statistics, Closure $onSuccess) : void {
		$row = [self::COLUMN_UUID => $player->getUniqueId()->toString()] + $statistics->toRow();
		$playerRow = $row + [self::COLUMN_NAME => $player->getName()];
		$dayRow = $row + [self::COLUMN_DAY => (new DateTimeImmutable())->format(LeaderboardPeriod::DATE_FORMAT)];
		$connector = $this->database->getConnector();

		$connector->executeGeneric(PlayerSql::PLAYERS_ADD, $playerRow, $onSuccess, $this->createErrorHandler());
		$connector->executeGeneric(PlayerSql::DAYS_ADD, $dayRow, $onSuccess, $this->createErrorHandler());
	}

	/**
	 * Finds the language a player chose, null if they never did.
	 *
	 * @param Closure(?string) : void $onSuccess
	 */
	public function getPlayerLanguage(UuidInterface $playerUuid, Closure $onSuccess) : void {
		$this->database->getConnector()->executeSelect(PlayerSql::LANGUAGES_GET, [
			self::COLUMN_UUID => $playerUuid->toString()
		], static function (array $rows) use ($onSuccess) : void {
			$locale = $rows[0][self::COLUMN_LOCALE] ?? null;
			$onSuccess(is_string($locale) ? $locale : null);
		}, $this->createErrorHandler());
	}

	/**
	 * Only saves it for when they come back: the translator changes it now.
	 *
	 * @internal
	 */
	public function setPlayerLanguage(UuidInterface $playerUuid, string $locale) : void {
		$this->database->getConnector()->executeGeneric(PlayerSql::LANGUAGES_SET, [
			self::COLUMN_UUID => $playerUuid->toString(),
			self::COLUMN_LOCALE => $locale
		], null, $this->createErrorHandler());
	}
}