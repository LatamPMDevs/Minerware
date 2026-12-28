-- #!sqlite

-- #{ table
	-- #{ players
		CREATE TABLE IF NOT EXISTS MinerwarePlayers
		(
			uuid             VARCHAR(36) PRIMARY KEY NOT NULL,
			name             VARCHAR(32) NOT NULL,
			wins             NUMERIC     DEFAULT 0,
			bossGamesWon     NUMERIC     DEFAULT 0,
			microgamesWon    NUMERIC     DEFAULT 0,
			gamesPlayed      NUMERIC     DEFAULT 0,
			microgamesPlayed NUMERIC     DEFAULT 0,
			timePlayed       NUMERIC     DEFAULT 0
		);
	-- #}
	-- #{ days
		CREATE TABLE IF NOT EXISTS MinerwareDailyStatistics
		(
			uuid              VARCHAR(36) NOT NULL,
			day               VARCHAR(10) NOT NULL,
			wins              NUMERIC DEFAULT 0,
			bossGamesWon      NUMERIC DEFAULT 0,
			microgamesWon     NUMERIC DEFAULT 0,
			gamesPlayed       NUMERIC DEFAULT 0,
			microgamesPlayed  NUMERIC DEFAULT 0,
			timePlayed        NUMERIC DEFAULT 0,
			PRIMARY KEY (uuid, day)
		);
	-- #}
	-- #{ languages
		CREATE TABLE IF NOT EXISTS MinerwareLanguages
		(
			uuid   VARCHAR(36) PRIMARY KEY NOT NULL,
			locale VARCHAR(8)  NOT NULL
		);
	-- #}
	-- #{ skins
		CREATE TABLE IF NOT EXISTS MinerwareSkins
		(
			uuid    VARCHAR(36) PRIMARY KEY NOT NULL,
			skin    TEXT        NOT NULL,
			savedAt BIGINT      NOT NULL
		);
	-- #}
-- #}

-- #{ data
	-- #{ players
		-- #{ get
			-- # :uuid string
			SELECT * FROM MinerwarePlayers WHERE uuid = :uuid;
		-- #}
		-- #{ getByName
			-- # :name string
			SELECT * FROM MinerwarePlayers WHERE LOWER(name) = LOWER(:name) ORDER BY gamesPlayed DESC LIMIT 1;
		-- #}
		-- #{ getTop
			-- # :statistic string
			-- # :limit int
			SELECT uuid, name, score FROM (
				SELECT uuid, name, CASE :statistic
					WHEN 'wins' THEN wins
					WHEN 'bossGamesWon' THEN bossGamesWon
					WHEN 'microgamesWon' THEN microgamesWon
					WHEN 'gamesPlayed' THEN gamesPlayed
					WHEN 'microgamesPlayed' THEN microgamesPlayed
					WHEN 'timePlayed' THEN timePlayed
				END AS score FROM MinerwarePlayers
			) AS scores WHERE score > 0 ORDER BY score DESC, name ASC LIMIT :limit;
		-- #}
		-- #{ add
			-- # :uuid string
			-- # :name string
			-- # :wins int
			-- # :bossGamesWon int
			-- # :microgamesWon int
			-- # :gamesPlayed int
			-- # :microgamesPlayed int
			-- # :timePlayed int
			INSERT INTO MinerwarePlayers(uuid, name, wins, bossGamesWon, microgamesWon, gamesPlayed, microgamesPlayed, timePlayed)
			VALUES(:uuid, :name, :wins, :bossGamesWon, :microgamesWon, :gamesPlayed, :microgamesPlayed, :timePlayed)
			ON CONFLICT(uuid) DO UPDATE SET
				wins = wins + :wins,
				bossGamesWon = bossGamesWon + :bossGamesWon,
				microgamesWon = microgamesWon + :microgamesWon,
				gamesPlayed = gamesPlayed + :gamesPlayed,
				microgamesPlayed = microgamesPlayed + :microgamesPlayed,
				timePlayed = timePlayed + :timePlayed,
				name = :name;
		-- #}
	-- #}
	-- #{ days
		-- #{ getTotal
			-- # :uuid string
			-- # :firstDay string
			SELECT SUM(wins) AS wins, SUM(bossGamesWon) AS bossGamesWon, SUM(microgamesWon) AS microgamesWon, SUM(gamesPlayed) AS gamesPlayed, SUM(microgamesPlayed) AS microgamesPlayed, SUM(timePlayed) AS timePlayed FROM MinerwareDailyStatistics WHERE uuid = :uuid AND day >= :firstDay;
		-- #}
		-- #{ getTop
			-- # :statistic string
			-- # :firstDay string
			-- # :limit int
			SELECT uuid, name, score FROM (
				SELECT players.uuid, players.name, SUM(CASE :statistic
					WHEN 'wins' THEN days.wins
					WHEN 'bossGamesWon' THEN days.bossGamesWon
					WHEN 'microgamesWon' THEN days.microgamesWon
					WHEN 'gamesPlayed' THEN days.gamesPlayed
					WHEN 'microgamesPlayed' THEN days.microgamesPlayed
					WHEN 'timePlayed' THEN days.timePlayed
				END) AS score FROM MinerwareDailyStatistics AS days
				INNER JOIN MinerwarePlayers AS players ON players.uuid = days.uuid
				WHERE days.day >= :firstDay GROUP BY players.uuid, players.name
			) AS scores WHERE score > 0 ORDER BY score DESC, name ASC LIMIT :limit;
		-- #}
		-- #{ add
			-- # :uuid string
			-- # :day string
			-- # :wins int
			-- # :bossGamesWon int
			-- # :microgamesWon int
			-- # :gamesPlayed int
			-- # :microgamesPlayed int
			-- # :timePlayed int
			INSERT INTO MinerwareDailyStatistics(uuid, day, wins, bossGamesWon, microgamesWon, gamesPlayed, microgamesPlayed, timePlayed)
			VALUES(:uuid, :day, :wins, :bossGamesWon, :microgamesWon, :gamesPlayed, :microgamesPlayed, :timePlayed)
			ON CONFLICT(uuid, day) DO UPDATE SET
				wins = wins + :wins,
				bossGamesWon = bossGamesWon + :bossGamesWon,
				microgamesWon = microgamesWon + :microgamesWon,
				gamesPlayed = gamesPlayed + :gamesPlayed,
				microgamesPlayed = microgamesPlayed + :microgamesPlayed,
				timePlayed = timePlayed + :timePlayed;
		-- #}
		-- #{ deleteBefore
			-- # :day string
			DELETE FROM MinerwareDailyStatistics WHERE day < :day;
		-- #}
	-- #}
	-- #{ languages
		-- #{ get
			-- # :uuid string
			SELECT locale FROM MinerwareLanguages WHERE uuid = :uuid;
		-- #}
		-- #{ set
			-- # :uuid string
			-- # :locale string
			INSERT OR REPLACE INTO MinerwareLanguages(uuid, locale)
			VALUES (:uuid, :locale);
		-- #}
	-- #}
	-- #{ skins
		-- #{ get
			-- # :uuid string
			SELECT skin FROM MinerwareSkins WHERE uuid = :uuid;
		-- #}
		-- #{ set
			-- # :uuid string
			-- # :skin string
			-- # :savedAt int
			INSERT OR REPLACE INTO MinerwareSkins(uuid, skin, savedAt)
			VALUES (:uuid, :skin, :savedAt);
		-- #}
		-- #{ deleteUnused
			-- # :savedBefore int
			-- # :keptUuids list:string
			DELETE FROM MinerwareSkins WHERE savedAt < :savedBefore AND uuid NOT IN :keptUuids;
		-- #}
	-- #}
-- #}