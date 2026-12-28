<?php

/*
 *  ______           _           _____ _         _
 * |  ____|         | |         / ____| |       | |
 * | |__   _ __   __| | ___ _ _| (___ | |_ _   _| | ___
 * |  __| | '_ \ / _` |/ _ \ '__\___ \| __| | | | |/ _ \
 * | |____| | | | (_| |  __/ |  ____) | |_| |_| | |  __/
 * |______|_| |_|\__,_|\___|_| |_____/ \__|\__, |_|\___|
 *                                          __/ |
 *                                         |___/
 *
 * A PocketMine-MP virion for runtime-themeable, surface-aware text styling.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author IvanCraft623
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\EnderGames\EnderStyle;

use pocketmine\color\Color;
use pocketmine\utils\TextFormat;
use function spl_object_id;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;
use function trim;

/**
 * Every colour code defined by PocketMine-MP's {@see TextFormat::COLORS}.
 */
enum TextColor : string{

	case BLACK = TextFormat::BLACK;
	case DARK_BLUE = TextFormat::DARK_BLUE;
	case DARK_GREEN = TextFormat::DARK_GREEN;
	case DARK_AQUA = TextFormat::DARK_AQUA;
	case DARK_RED = TextFormat::DARK_RED;
	case DARK_PURPLE = TextFormat::DARK_PURPLE;
	case GOLD = TextFormat::GOLD;
	case GRAY = TextFormat::GRAY;
	case DARK_GRAY = TextFormat::DARK_GRAY;
	case BLUE = TextFormat::BLUE;
	case GREEN = TextFormat::GREEN;
	case AQUA = TextFormat::AQUA;
	case RED = TextFormat::RED;
	case LIGHT_PURPLE = TextFormat::LIGHT_PURPLE;
	case YELLOW = TextFormat::YELLOW;
	case WHITE = TextFormat::WHITE;
	case MINECOIN_GOLD = TextFormat::MINECOIN_GOLD;
	case MATERIAL_QUARTZ = TextFormat::MATERIAL_QUARTZ;
	case MATERIAL_IRON = TextFormat::MATERIAL_IRON;
	case MATERIAL_NETHERITE = TextFormat::MATERIAL_NETHERITE;
	case MATERIAL_REDSTONE = TextFormat::MATERIAL_REDSTONE;
	case MATERIAL_COPPER = TextFormat::MATERIAL_COPPER;
	case MATERIAL_GOLD = TextFormat::MATERIAL_GOLD;
	case MATERIAL_EMERALD = TextFormat::MATERIAL_EMERALD;
	case MATERIAL_DIAMOND = TextFormat::MATERIAL_DIAMOND;
	case MATERIAL_LAPIS = TextFormat::MATERIAL_LAPIS;
	case MATERIAL_AMETHYST = TextFormat::MATERIAL_AMETHYST;
	case MATERIAL_RESIN = TextFormat::MATERIAL_RESIN;

	public function getCanonicalName() : string{
		return strtolower($this->name);
	}

	public function getInlineTag() : string{
		return "<color:" . $this->getCanonicalName() . ">";
	}

	public function getAmpersand() : string{
		return "&" . substr($this->value, strlen(TextFormat::ESCAPE));
	}

	/**
	 * Returns PocketMine's immutable RGBA colour corresponding to this formatting code.
	 */
	public function getRgbValue() : Color{
		/** @var array<int, Color> $cache */
		static $cache = [];

		return $cache[spl_object_id($this)] ??= Color::fromRGB(match($this){
			self::BLACK => 0x000000,
			self::DARK_BLUE => 0x0000aa,
			self::DARK_GREEN => 0x00aa00,
			self::DARK_AQUA => 0x00aaaa,
			self::DARK_RED => 0xaa0000,
			self::DARK_PURPLE => 0xaa00aa,
			self::GOLD => 0xffaa00,
			self::GRAY => 0xaaaaaa,
			self::DARK_GRAY => 0x555555,
			self::BLUE => 0x5555ff,
			self::GREEN => 0x55ff55,
			self::AQUA => 0x55ffff,
			self::RED => 0xff5555,
			self::LIGHT_PURPLE => 0xff55ff,
			self::YELLOW => 0xffff55,
			self::WHITE => 0xffffff,
			self::MINECOIN_GOLD => 0xdddd00,
			self::MATERIAL_QUARTZ => 0xe2d3d1,
			self::MATERIAL_IRON => 0xcec9c9,
			self::MATERIAL_NETHERITE => 0x44393a,
			self::MATERIAL_REDSTONE => 0x961506,
			self::MATERIAL_COPPER => 0xb4684d,
			self::MATERIAL_GOLD => 0xdeb02c,
			self::MATERIAL_EMERALD => 0x119f36,
			self::MATERIAL_DIAMOND => 0x2cb9a8,
			self::MATERIAL_LAPIS => 0x20487a,
			self::MATERIAL_AMETHYST => 0x9a5cc5,
			self::MATERIAL_RESIN => 0xfc7812,
		});
	}

	public function isReadableOn(Surface $surface, float $minContrast = Surface::DEFAULT_MIN_CONTRAST) : bool{
		return $surface->isReadableColor($this, $minContrast);
	}

	/**
	 * Parses a canonical colour name (`light_purple`), ampersand code (`&d`), or section code (`§d`).
	 */
	public static function tryParse(string $value) : ?self{
		$normalized = strtolower(trim($value));
		if($normalized === ""){
			return null;
		}
		if(str_starts_with($normalized, "&") && strlen($normalized) === 2){
			return self::tryFrom(TextFormat::ESCAPE . $normalized[1]);
		}
		if(str_starts_with($normalized, TextFormat::ESCAPE)){
			return self::tryFrom($normalized);
		}
		/** @var array<string, self>|null $byName */
		static $byName = null;
		if($byName === null){
			$byName = [];
			foreach(self::cases() as $case){
				$byName[strtolower($case->name)] = $case;
			}
		}
		return $byName[$normalized] ?? null;
	}

	/**
	 * Resolves a case-sensitive inline colour tag such as `<color:aqua>` or `<color:material_amethyst>`.
	 */
	public static function tryFromInlineTag(string $tag) : ?self{
		if(!str_starts_with($tag, "<color:") || !str_ends_with($tag, ">")){
			return null;
		}
		/** @var array<string, self>|null $byCanonicalName */
		static $byCanonicalName = null;
		if($byCanonicalName === null){
			$byCanonicalName = [];
			foreach(self::cases() as $case){
				$byCanonicalName[$case->getCanonicalName()] = $case;
			}
		}
		return $byCanonicalName[substr($tag, 7, -1)] ?? null;
	}

	/**
	 * @throws \InvalidArgumentException
	 */
	public static function parse(string $value) : self{
		return self::tryParse($value) ?? throw new \InvalidArgumentException("Unknown colour '$value'");
	}
}