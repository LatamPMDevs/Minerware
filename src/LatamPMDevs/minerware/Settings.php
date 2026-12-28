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

namespace LatamPMDevs\minerware;

use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\config\ConfigReader;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\config\InvalidConfigException;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\ArenaRules;
use LatamPMDevs\minerware\arena\ChatMode;
use LatamPMDevs\minerware\block\BlockWriting;
use LatamPMDevs\minerware\language\LanguageStore;

/**
 * What config.yml says, read once at startup.
 *
 * @phpstan-type DatabaseConfig array{
 * 	type: self::DATABASE_SQLITE|self::DATABASE_MYSQL,
 * 	sqlite: array{file: string},
 * 	mysql: array{
 * 		host: string,
 * 		port: int,
 * 		username: string,
 * 		password: string,
 * 		schema: string
 * 	},
 * 	worker-limit: int
 * }
 */
final readonly class Settings {

	private const KEY_BLOCK_WRITING = "block-writing";
	private const KEY_CHAT = "chat";
	private const KEY_DATABASE = "database";
	private const KEY_DATABASE_TYPE = "type";

	public const DATABASE_SQLITE = "sqlite";
	public const DATABASE_MYSQL = "mysql";

	/**
	 * @param DatabaseConfig $database what libasynql needs to connect
	 */
	private function __construct(
		private string $defaultLanguage,
		private string $serverIp,
		private int $maxArenas,
		private int $minPlayers,
		private int $startingTimeSeconds,
		private float $joinCooldownSeconds,
		private ChatMode $chatMode,
		private BlockWriting $blockWriting,
		private array $database
	) {
	}

	/**
	 * @param array<mixed> $data what config.yml has, still unchecked
	 *
	 * @throws InvalidConfigException
	 */
	public static function fromArray(array $data) : self {
		$reader = new ConfigReader($data);
		$chatMode = $reader->readString(self::KEY_CHAT, ChatMode::MATCH->value);
		$blockWriting = $reader->readString(self::KEY_BLOCK_WRITING, BlockWriting::ASYNC->value);
		$settings = new self(
			defaultLanguage: $reader->readString("default-language", LanguageStore::FALLBACK_LOCALE),
			serverIp: $reader->readString("server-ip", "yourserverip.net"),
			maxArenas: $reader->readInt("max-arenas", 15, min: 1),
			minPlayers: $reader->readInt(ArenaRules::KEY_MIN_PLAYERS, Arena::MIN_PLAYERS, min: Arena::MIN_PLAYERS, max: Arena::MAX_PLAYERS),
			startingTimeSeconds: $reader->readInt(
				ArenaRules::KEY_STARTING_TIME,
				120,
				min: ArenaRules::MIN_STARTING_TIME_SECONDS,
				max: ArenaRules::MAX_STARTING_TIME_SECONDS
			),
			joinCooldownSeconds: $reader->readFloat("join-cooldown", 2.0, min: 0.0),
			chatMode: ChatMode::tryFrom($chatMode)
				?? throw new InvalidConfigException(self::KEY_CHAT, "must be match or server, got $chatMode"),
			blockWriting: BlockWriting::tryFrom($blockWriting)
				?? throw new InvalidConfigException(self::KEY_BLOCK_WRITING, "must be async or sync, got $blockWriting"),
			database: self::readDatabase($reader->readSection(self::KEY_DATABASE))
		);
		$reader->assertNoUnknownKeys();

		return $settings;
	}

	/**
	 * @return DatabaseConfig what libasynql needs to connect
	 *
	 * @throws InvalidConfigException
	 */
	private static function readDatabase(ConfigReader $reader) : array {
		$sqlite = $reader->readSection(self::DATABASE_SQLITE);
		$mysql = $reader->readSection(self::DATABASE_MYSQL);
		$type = $reader->readString(self::KEY_DATABASE_TYPE, self::DATABASE_SQLITE);
		if ($type !== self::DATABASE_SQLITE && $type !== self::DATABASE_MYSQL) {
			throw new InvalidConfigException(
				self::KEY_DATABASE . "." . self::KEY_DATABASE_TYPE,
				"must be " . self::DATABASE_SQLITE . " or " . self::DATABASE_MYSQL . ", got $type"
			);
		}

		return [
			self::KEY_DATABASE_TYPE => $type,
			self::DATABASE_SQLITE => ["file" => $sqlite->readString("file", "database/Minerware.db")],
			self::DATABASE_MYSQL => [
				"host" => $mysql->readString("host", "127.0.0.1"),
				"port" => $mysql->readInt("port", 3306, min: 1, max: 65535),
				"username" => $mysql->readString("username", "root"),
				"password" => $mysql->readString("password", "", allowEmpty: true),
				"schema" => $mysql->readString("schema", "minerware")
			],
			"worker-limit" => $reader->readInt("worker-limit", 1, min: 1)
		];
	}

	public function getDefaultLanguage() : string {
		return $this->defaultLanguage;
	}

	public function getServerIp() : string {
		return $this->serverIp;
	}

	public function getMaxArenas() : int {
		return $this->maxArenas;
	}

	public function getMinPlayers() : int {
		return $this->minPlayers;
	}

	public function getStartingTimeSeconds() : int {
		return $this->startingTimeSeconds;
	}

	public function getJoinCooldownSeconds() : float {
		return $this->joinCooldownSeconds;
	}

	public function getChatMode() : ChatMode {
		return $this->chatMode;
	}

	public function getBlockWriting() : BlockWriting {
		return $this->blockWriting;
	}

	/**
	 * @return DatabaseConfig what libasynql needs to connect
	 */
	public function getDatabase() : array {
		return $this->database;
	}
}