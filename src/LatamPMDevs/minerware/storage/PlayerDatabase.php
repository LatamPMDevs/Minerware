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

use DateTimeImmutable;
use LatamPMDevs\minerware\Settings;
use LatamPMDevs\minerware\statistics\LeaderboardPeriod;
use LogicException;
use pocketmine\plugin\PluginBase;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\poggit\libasynql\ConfigException;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\poggit\libasynql\DataConnector;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\poggit\libasynql\ExtensionMissingException;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\poggit\libasynql\libasynql;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\poggit\libasynql\SqlError;
use Symfony\Component\Filesystem\Path;
use function is_dir;
use function mkdir;

/**
 * The connection of {@see PlayerStorage} and {@see SkinStorage}, which only the plugin opens and closes.
 *
 * @phpstan-import-type DatabaseConfig from Settings
 * @phpstan-type Row array<string, int|float|string|null>
 */
final class PlayerDatabase {

	public const COLUMN_DAY = "day";

	private const KEPT_DAYS = 62; //enough for the longest LeaderboardPeriod

	private ?DataConnector $connector = null;

	/**
	 * @param DatabaseConfig $settings what libasynql needs to connect
	 */
	public function __construct(
		private readonly PluginBase $plugin,
		private readonly array $settings
	) {
	}

	/**
	 * @throws DatabaseConnectException
	 */
	public function connect() : void {
		if ($this->settings["type"] === Settings::DATABASE_SQLITE) {
			$folder = Path::getDirectory(Path::makeAbsolute($this->settings[Settings::DATABASE_SQLITE]["file"], $this->plugin->getDataFolder()));
			if (!is_dir($folder)) {
				mkdir($folder, 0777, true);
			}
		}

		try {
			$this->connector = $this->createConnector();
		} catch (SqlError | ConfigException | ExtensionMissingException $e) {
			throw new DatabaseConnectException($e->getMessage(), previous: $e);
		}
	}

	/**
	 * @throws SqlError
	 * @throws ConfigException
	 * @throws ExtensionMissingException
	 */
	private function createConnector() : DataConnector {
		$connector = libasynql::create($this->plugin, $this->settings, [
			Settings::DATABASE_SQLITE => "database/sqlite.sql",
			Settings::DATABASE_MYSQL => "database/mysql.sql"
		]);

		$connector->executeGeneric(PlayerSql::TABLE_PLAYERS);
		$connector->executeGeneric(PlayerSql::TABLE_DAYS);
		$connector->executeGeneric(PlayerSql::TABLE_LANGUAGES);
		$connector->executeGeneric(PlayerSql::TABLE_SKINS);
		$connector->waitAll(); // with several workers, what comes next could run before the tables exist

		$connector->executeGeneric(PlayerSql::DAYS_DELETE_BEFORE, [
			self::COLUMN_DAY => (new DateTimeImmutable("-" . self::KEPT_DAYS . " days"))->format(LeaderboardPeriod::DATE_FORMAT)
		]);

		return $connector;
	}

	public function isConnected() : bool {
		return $this->connector !== null;
	}

	public function close() : void {
		$connector = $this->connector;
		$this->connector = null; // what finishes while it closes can't ask for more
		$connector?->waitAll(); // or the errors of the last queries would not be logged
		$connector?->close();
	}

	public function getConnector() : DataConnector {
		return $this->connector ?? throw new LogicException("The database is not connected");
	}
}