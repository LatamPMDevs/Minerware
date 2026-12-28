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
use IvanCraft623\Ludus\testing\TestPlayer;
use LatamPMDevs\minerware\Settings;
use LatamPMDevs\minerware\statistics\LeaderboardPeriod;
use LatamPMDevs\minerware\statistics\PlayerStatistics;
use LatamPMDevs\minerware\statistics\Statistic;
use Logger;
use PHPUnit\Framework\TestCase;
use pocketmine\plugin\PluginBase;
use poggit\libasynql\DataConnector;
use poggit\libasynql\generic\GenericStatementFileParser;
use poggit\libasynql\GenericStatement;
use ReflectionProperty;
use SQLite3;
use function array_keys;
use function array_map;
use function count;
use function dirname;
use function fopen;
use function implode;
use function ksort;
use function str_replace;

/**
 * Runs the queries of the plugin in a database in memory.
 *
 * @phpstan-import-type Row from PlayerDatabase
 */
final class PlayerSqlTest extends TestCase {

	private const ALICE = "00000000-0000-0000-0000-000000000001";
	private const BOB = "00000000-0000-0000-0000-000000000002";

	private SQLite3 $database;

	/** @var array<string, GenericStatement> */
	private array $statements;

	protected function setUp() : void {
		$this->database = new SQLite3(":memory:");
		$this->database->enableExceptions(true);
		$this->statements = self::readStatements("sqlite");

		$this->execute("table.players");
		$this->execute("table.days");
		$this->execute("table.languages");
		$this->execute("table.skins");
	}

	/**
	 * @return array<string, GenericStatement>
	 */
	private static function readStatements(string $dialect) : array {
		$path = dirname(__DIR__, 3) . "/resources/database/$dialect.sql";
		$file = fopen($path, "rb");
		self::assertNotFalse($file);
		$parser = new GenericStatementFileParser($path, $file);
		$parser->parse();
		$statements = $parser->getResults();
		ksort($statements);

		return $statements;
	}

	/**
	 * @param array<string, int|string|list<string>> $variables
	 *
	 * @return list<Row>
	 */
	private function execute(string $name, array $variables = []) : array {
		$rows = [];

		foreach ($this->statements[$name]->format($variables, null, $arguments) as $query) {
			$statement = $this->database->prepare($query);
			self::assertNotFalse($statement);

			$result = $statement->execute();
			self::assertNotFalse($result);
			while ($result->numColumns() > 0 && ($row = $result->fetchArray(SQLITE3_ASSOC)) !== false) {
				/** @var Row $row SQLite has no other types */
				$rows[] = $row;
			}
		}

		return $rows;
	}

	private function add(string $uuid, string $name, string $day, PlayerStatistics $statistics) : void {
		$this->execute("data.players.add", ["uuid" => $uuid, "name" => $name] + $statistics->toRow());
		$this->execute("data.days.add", ["uuid" => $uuid, "day" => $day] + $statistics->toRow());
	}

	public function testEveryStatisticIsAddedUp() : void {
		$statistics = new PlayerStatistics();
		foreach (Statistic::cases() as $index => $statistic) {
			$statistics->add($statistic, $index + 1);
		}

		$this->add(self::ALICE, "Alice", "2026-12-22", $statistics);
		$this->add(self::ALICE, "Alicia", "2026-12-22", $statistics);
		$this->add(self::ALICE, "Alicia", "2026-12-23", $statistics);

		$player = $this->execute("data.players.getByName", ["name" => "alicia"])[0];
		$sinceYesterday = $this->execute("data.days.getTotal", ["uuid" => self::ALICE, "firstDay" => "2026-12-22"])[0];
		$today = $this->execute("data.days.getTotal", ["uuid" => self::ALICE, "firstDay" => "2026-12-23"])[0];
		foreach (Statistic::cases() as $index => $statistic) {
			self::assertSame(3 * ($index + 1), PlayerStatistics::fromRow($player)->get($statistic));
			self::assertSame(3 * ($index + 1), PlayerStatistics::fromRow($sinceYesterday)->get($statistic));
			self::assertSame($index + 1, PlayerStatistics::fromRow($today)->get($statistic));
		}
	}

	public function testWhatIsSavedAboutAPlayerCanBeReadAgain() : void {
		$player = new TestPlayer(1, "Alice");
		$connector = self::createStub(DataConnector::class);
		$connector->method("executeGeneric")->willReturnCallback(function (string $query, array $variables) : void {
			$this->execute($query, $variables);
		});
		$connector->method("executeSelect")->willReturnCallback(function (string $query, array $variables, Closure $onSelected) : void {
			$onSelected($this->execute($query, $variables));
		});
		$database = new PlayerDatabase(self::createStub(PluginBase::class), Settings::fromArray([])->getDatabase());
		(new ReflectionProperty(PlayerDatabase::class, "connector"))->setValue($database, $connector);
		$storage = new PlayerStorage($database, self::createStub(Logger::class));
		$onError = static fn () => self::fail("The database failed");

		$storage->addStatistics($player, (new PlayerStatistics())->add(Statistic::WINS, 3), static function () : void {});

		$answers = 0;
		foreach (LeaderboardPeriod::cases() as $period) {
			$storage->getScore($player->getUniqueId(), Statistic::WINS, $period, static function (int $score) use (&$answers) : void {
				self::assertSame(3, $score);
				$answers++;
			});
			$storage->getTopPlayers(Statistic::WINS, $period, 10, static function (array $entries) use (&$answers) : void {
				self::assertCount(1, $entries);
				$answers++;
			}, $onError);
		}
		$onData = static function (?PlayerData $data) use (&$answers) : void {
			self::assertSame(3, $data?->getStatistics()->get(Statistic::WINS));
			$answers++;
		};
		$storage->getPlayerData($player->getUniqueId(), $onData, $onError);
		$storage->getPlayerDataByName("alice", $onData, $onError);
		self::assertSame(2 * count(LeaderboardPeriod::cases()) + 2, $answers);
	}

	public function testLeaderboardsOrderPlayersByAnyStatisticAndPeriod() : void {
		$this->add(self::ALICE, "Alice", "2026-12-01", (new PlayerStatistics())->add(Statistic::WINS, 5));
		$this->add(self::ALICE, "Alice", "2026-12-23", (new PlayerStatistics())->add(Statistic::WINS));
		$this->add(self::BOB, "Bob", "2026-12-23", (new PlayerStatistics())->add(Statistic::WINS, 2)->add(Statistic::MICROGAMES_WON));

		self::assertSame([
			["uuid" => self::ALICE, "name" => "Alice", "score" => 6],
			["uuid" => self::BOB, "name" => "Bob", "score" => 2]
		], $this->execute("data.players.getTop", ["statistic" => Statistic::WINS->value, "limit" => 10]));
		self::assertSame([
			["uuid" => self::BOB, "name" => "Bob", "score" => 2],
			["uuid" => self::ALICE, "name" => "Alice", "score" => 1]
		], $this->execute("data.days.getTop", ["statistic" => Statistic::WINS->value, "firstDay" => "2026-12-21", "limit" => 10]));
		self::assertCount(1, $this->execute("data.days.getTop", ["statistic" => Statistic::WINS->value, "firstDay" => "2026-12-21", "limit" => 1]));
	}

	public function testEveryStatisticHasItsLeaderboard() : void {
		$statistics = new PlayerStatistics();
		foreach (Statistic::cases() as $index => $statistic) {
			$statistics->add($statistic, $index + 1);
		}
		$this->add(self::ALICE, "Alice", "2026-12-23", $statistics);

		foreach (Statistic::cases() as $index => $statistic) {
			$expected = [["uuid" => self::ALICE, "name" => "Alice", "score" => $index + 1]];
			self::assertSame($expected, $this->execute("data.players.getTop", ["statistic" => $statistic->value, "limit" => 10]));
			self::assertSame($expected, $this->execute("data.days.getTop", ["statistic" => $statistic->value, "firstDay" => "2026-12-21", "limit" => 10]));
		}
	}

	public function testOldDaysAreDeletedButNotTheTotal() : void {
		$this->add(self::ALICE, "Alice", "2026-10-01", (new PlayerStatistics())->add(Statistic::WINS, 5));
		$this->add(self::ALICE, "Alice", "2026-12-23", (new PlayerStatistics())->add(Statistic::WINS));

		$this->execute("data.days.deleteBefore", ["day" => "2026-12-23"]);
		self::assertSame(1, PlayerStatistics::fromRow($this->execute("data.days.getTotal", ["uuid" => self::ALICE, "firstDay" => "2026-01-01"])[0])->get(Statistic::WINS));
		self::assertSame(6, PlayerStatistics::fromRow($this->execute("data.players.get", ["uuid" => self::ALICE])[0])->get(Statistic::WINS));
	}

	public function testEachPlayerHasOneLanguage() : void {
		$this->execute("data.languages.set", ["uuid" => self::ALICE, "locale" => "en_US"]);
		$this->execute("data.languages.set", ["uuid" => self::ALICE, "locale" => "es_MX"]);

		self::assertSame([["locale" => "es_MX"]], $this->execute("data.languages.get", ["uuid" => self::ALICE]));
		self::assertSame([], $this->execute("data.languages.get", ["uuid" => self::BOB]));
	}

	public function testEachPlayerHasOneSkin() : void {
		$this->execute("data.skins.set", ["uuid" => self::ALICE, "skin" => "old", "savedAt" => 100]);
		$this->execute("data.skins.set", ["uuid" => self::ALICE, "skin" => "new", "savedAt" => 200]);

		self::assertSame([["skin" => "new"]], $this->execute("data.skins.get", ["uuid" => self::ALICE]));
		self::assertSame([], $this->execute("data.skins.get", ["uuid" => self::BOB]));
	}

	public function testOnlyOldSkinsOfNobodyInALeaderboardAreDeleted() : void {
		$carol = "00000000-0000-0000-0000-000000000003";
		$this->execute("data.skins.set", ["uuid" => self::ALICE, "skin" => "best", "savedAt" => 100]);
		$this->execute("data.skins.set", ["uuid" => self::BOB, "skin" => "old", "savedAt" => 100]);
		$this->execute("data.skins.set", ["uuid" => $carol, "skin" => "recent", "savedAt" => 200]);

		$this->execute("data.skins.deleteUnused", ["savedBefore" => 200, "keptUuids" => [self::ALICE]]);
		self::assertCount(1, $this->execute("data.skins.get", ["uuid" => self::ALICE]));
		self::assertCount(0, $this->execute("data.skins.get", ["uuid" => self::BOB]));
		self::assertCount(1, $this->execute("data.skins.get", ["uuid" => $carol]));
	}

	/**
	 * MySQL doesn't run here, so its queries must be the ones of SQLite, except for what each one writes in its own way.
	 */
	public function testMySqlHasTheSameQueries() : void {
		$getText = static fn (GenericStatement $statement) : string => str_replace(
			["ON CONFLICT(uuid) DO UPDATE SET", "ON CONFLICT(uuid, day) DO UPDATE SET", "INSERT OR REPLACE INTO", "MEDIUMTEXT  "],
			["ON DUPLICATE KEY UPDATE", "ON DUPLICATE KEY UPDATE", "REPLACE INTO", "TEXT        "],
			implode("\n", $statement->getQuery())
		);
		$getVariables = static fn (GenericStatement $statement) : array => array_keys($statement->getVariables());
		$mysql = self::readStatements("mysql");

		self::assertSame(array_map($getVariables, $this->statements), array_map($getVariables, $mysql));
		self::assertSame(array_map($getText, $this->statements), array_map($getText, $mysql));
	}
}
