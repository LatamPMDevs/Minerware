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

namespace LatamPMDevs\minerware\statistics;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class LeaderboardPeriodTest extends TestCase {

	public function testTheWeekBeginsOnMonday() : void {
		self::assertSame("2026-12-21", LeaderboardPeriod::WEEKLY->getFirstDay(new DateTimeImmutable("2026-12-21 00:00")));
		self::assertSame("2026-12-21", LeaderboardPeriod::WEEKLY->getFirstDay(new DateTimeImmutable("2026-12-23 12:00")));
		self::assertSame("2026-12-21", LeaderboardPeriod::WEEKLY->getFirstDay(new DateTimeImmutable("2026-12-27 23:59")));
		self::assertSame("2026-12-28", LeaderboardPeriod::WEEKLY->getFirstDay(new DateTimeImmutable("2027-01-01 12:00")));
	}
}
