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

/**
 * Query names defined in `resources/database`.
 */
final class PlayerSql {

	public const TABLE_PLAYERS = "table.players";
	public const TABLE_DAYS = "table.days";
	public const TABLE_LANGUAGES = "table.languages";
	public const TABLE_SKINS = "table.skins";
	public const DAYS_DELETE_BEFORE = "data.days.deleteBefore";
	public const PLAYERS_GET = "data.players.get";
	public const PLAYERS_GET_BY_NAME = "data.players.getByName";
	public const PLAYERS_GET_TOP = "data.players.getTop";
	public const DAYS_GET_TOP = "data.days.getTop";
	public const DAYS_GET_TOTAL = "data.days.getTotal";
	public const PLAYERS_ADD = "data.players.add";
	public const DAYS_ADD = "data.days.add";
	public const LANGUAGES_GET = "data.languages.get";
	public const LANGUAGES_SET = "data.languages.set";
	public const SKINS_GET = "data.skins.get";
	public const SKINS_SET = "data.skins.set";
	public const SKINS_DELETE_UNUSED = "data.skins.deleteUnused";
}
