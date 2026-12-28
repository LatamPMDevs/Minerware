<?php

/*
 *  _               _
 * | |             | |
 * | |    _   _  __| |_   _ ___
 * | |   | | | |/ _` | | | / __|
 * | |___| |_| | (_| | |_| \__ \
 * |______\__,_|\__,_|\__,_|___/
 *
 * A composable PocketMine-MP virion for building minigames.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author IvanCraft623
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\sign;

use InvalidArgumentException;
use pocketmine\block\utils\SignText;
use pocketmine\utils\TextFormat;
use function strtolower;
use function trim;

/**
 * How the text of a join sign is read and written.
 */
final readonly class JoinSignFormat{

	private string $normalizedMarker;

	/**
	 * @param non-empty-string $marker first-line marker, e.g. "[murder]"
	 */
	public function __construct(string $marker){
		$normalized = strtolower(trim(TextFormat::clean($marker)));
		if($normalized === ""){
			throw new InvalidArgumentException("Join sign marker must not be empty");
		}

		$this->normalizedMarker = $normalized;
	}

	public function isJoinSign(SignText $text) : bool{
		return strtolower(trim(TextFormat::clean($text->getLine(0)))) === $this->normalizedMarker;
	}

	/**
	 * Returns what the second line asks for, such as the name of a map, or null if it is empty.
	 */
	public function getFilter(SignText $text) : ?string{
		$filter = trim(TextFormat::clean($text->getLine(1)));
		return $filter === "" ? null : $filter;
	}

	/**
	 * Returns a copy of $text with lines 2 and 3 replaced while preserving the marker and filter lines, the dye and the glow.
	 */
	public function withState(SignText $text, string $statusLine, string $playersLine) : SignText{
		return new SignText(
			[$text->getLine(0), $text->getLine(1), $statusLine, $playersLine],
			$text->getBaseColor(),
			$text->isGlowing()
		);
	}
}