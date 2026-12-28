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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\EnderGames\EnderStyle;

use pocketmine\utils\TextFormat;
use function sprintf;
use function str_ends_with;
use function trim;

/**
 * Immutable brand formatting, semantic tones, and named colours assigned to one {@see Surface}.
 */
final class SurfacePalette{

	private static ?self $defaultDark = null;

	private static ?self $defaultLight = null;

	/** @var non-empty-string */
	public readonly string $brand;

	public function __construct(
		string $brand,
		public readonly TonePalette $tones,
		public readonly ColorPalette $colors
	){
		$normalized = Formatting::normalizeAmpersands($brand);
		if($normalized === "" || trim(Formatting::stripCodes($normalized)) === ""){
			throw InvalidThemeException::at("brand", "must contain visible text");
		}
		if(str_ends_with($normalized, TextFormat::ESCAPE)){
			throw InvalidThemeException::at("brand", "must not end with a dangling formatting escape");
		}
		$this->brand = $normalized;
	}

	public static function DEFAULT_DARK() : self{
		return self::$defaultDark ??= new self(
			TextFormat::BOLD . TextColor::WHITE->value . "Server",
			TonePalette::DEFAULT_DARK(),
			ColorPalette::DEFAULT_DARK()
		);
	}

	public static function DEFAULT_LIGHT() : self{
		return self::$defaultLight ??= new self(
			TextFormat::BOLD . TextColor::BLACK->value . "Server",
			TonePalette::DEFAULT_LIGHT(),
			ColorPalette::DEFAULT_LIGHT()
		);
	}

	public function with(
		?string $brand = null,
		?TonePalette $tones = null,
		?ColorPalette $colors = null
	) : self{
		return new self(
			brand: $brand ?? $this->brand,
			tones: $tones ?? $this->tones,
			colors: $colors ?? $this->colors
		);
	}

	public function getResetCode() : string{
		return TextFormat::RESET . $this->tones->plain->value;
	}

	public function getCodeFor(Tag $tag) : string{
		return match($tag){
			Tag::BRAND => $this->brand . $this->getResetCode(),
			Tag::DIM => $this->tones->dim->value,
			Tag::VALUE => $this->tones->value->value,
			Tag::OK => $this->tones->ok->value,
			Tag::ERROR => $this->tones->error->value,
			Tag::WARNING => $this->tones->warning->value,
			Tag::BOLD => TextFormat::BOLD,
			Tag::ITALIC => TextFormat::ITALIC,
			Tag::OBFUSCATED => TextFormat::OBFUSCATED,
			Tag::RESET => $this->getResetCode(),
		};
	}

	/**
	 * @return array<string, string> tag value => rendered Minecraft codes
	 */
	public function getTagTable() : array{
		$table = [];
		foreach(Tag::cases() as $tag){
			$table[$tag->value] = $this->getCodeFor($tag);
		}
		foreach($this->colors->all() as $name => $color){
			$table["<$name>"] = $color->value;
		}
		return $table;
	}

	/**
	 * @throws InvalidThemeException
	 */
	public function validateFor(
		Surface $surface,
		string $path = "palette",
		float $minContrast = Surface::DEFAULT_MIN_CONTRAST
	) : void{
		foreach(Formatting::extractCodes($this->brand) as $code){
			if($code === TextFormat::RESET || isset(TextFormat::FORMATS[$code])){
				continue;
			}
			$color = TextColor::tryFrom($code);
			if($color === null){
				throw InvalidThemeException::at("$path.brand", "unknown formatting code '$code'");
			}
			$ratio = $surface->getContrastRatio($color);
			if($ratio < $minContrast){
				throw InvalidThemeException::at(
					"$path.brand",
					sprintf(
						"colour '%s' (%s) has contrast ratio %.2f on %s surface (minimum %.2f)",
						$color->getCanonicalName(),
						$color->value,
						$ratio,
						$surface->name,
						$minContrast
					)
				);
			}
		}
		$this->tones->validateFor($surface, "$path.tones", $minContrast);
		$this->colors->validateFor($surface, "$path.colors", $minContrast);
	}
}