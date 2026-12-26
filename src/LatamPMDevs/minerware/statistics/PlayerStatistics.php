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

use LatamPMDevs\minerware\storage\PlayerDatabase;
use function is_numeric;

/**
 * The value of each {@see Statistic} of a player, in one game or in all of them.
 *
 * @phpstan-import-type Row from PlayerDatabase
 */
final class PlayerStatistics {

	/** @var array<value-of<Statistic>, int> */
	private array $values = [];

	/**
	 * @param Row $row column => value
	 */
	public static function fromRow(array $row) : self {
		$statistics = new self();

		foreach (Statistic::cases() as $statistic) {
			$value = $row[$statistic->value] ?? null;
			if (is_numeric($value)) {
				$statistics->add($statistic, (int) $value);
			}
		}

		return $statistics;
	}

	public function get(Statistic $statistic) : int {
		return $this->values[$statistic->value] ?? 0;
	}

	public function add(Statistic $statistic, int $amount = 1) : self {
		$this->values[$statistic->value] = $this->get($statistic) + $amount;
		return $this;
	}

	/**
	 * @return array<value-of<Statistic>, int> column => value, with every statistic
	 */
	public function toRow() : array {
		$row = [];

		foreach (Statistic::cases() as $statistic) {
			$row[$statistic->value] = $this->get($statistic);
		}

		return $row;
	}
}
