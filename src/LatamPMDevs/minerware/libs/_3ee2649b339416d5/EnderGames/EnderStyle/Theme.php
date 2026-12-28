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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\EnderGames\EnderStyle;

use pocketmine\utils\TextFormat;
use function array_key_exists;
use function array_keys;
use function get_debug_type;
use function implode;
use function is_array;
use function is_finite;
use function is_float;
use function is_int;
use function is_string;
use function preg_match_all;
use function sprintf;
use function str_ends_with;
use function str_starts_with;
use function substr;

/**
 * Immutable theme configuring the brand name, chat prefix, dark/light {@see SurfacePalette}s, and contrast threshold.
 */
final class Theme{

	private static ?self $default = null;

	/** @var non-empty-string */
	public readonly string $brandName;

	public function __construct(
		string $brandName,
		public readonly string $chatPrefix,
		public readonly SurfacePalette $dark,
		public readonly SurfacePalette $light,
		public readonly float $minContrastRatio = Surface::DEFAULT_MIN_CONTRAST
	){
		if($brandName === ""){
			throw InvalidThemeException::at("brand-name", "must not be empty");
		}
		if(Formatting::containsRawCodes($brandName)){
			throw InvalidThemeException::at("brand-name", "must not contain raw formatting codes");
		}
		if(Formatting::containsRawCodes($chatPrefix)){
			throw InvalidThemeException::at("chat-prefix", "must not contain raw formatting codes");
		}
		if(!is_finite($minContrastRatio) || $minContrastRatio < 1.0 || $minContrastRatio > 21.0){
			throw InvalidThemeException::at("min-contrast-ratio", "must be between 1.0 and 21.0");
		}

		$this->brandName = $brandName;
		foreach($this->dark->colors->getTagNames() as $name){
			if(!$this->light->colors->has($name)){
				throw InvalidThemeException::at(
					"light.colors.$name",
					"missing colour tag '$name' defined on DARK surface"
				);
			}
		}
		foreach($this->light->colors->getTagNames() as $name){
			if(!$this->dark->colors->has($name)){
				throw InvalidThemeException::at(
					"dark.colors.$name",
					"missing colour tag '$name' defined on LIGHT surface"
				);
			}
		}

		if(preg_match_all(StyleLinter::TAG_PATTERN, $chatPrefix, $matches) > 0){
			$unknownTags = [];
			foreach($matches[0] as $tag){
				if(!$this->isKnownTag($tag)){
					$unknownTags[$tag] = true;
					continue;
				}
				$inline = TextColor::tryFromInlineTag($tag);
				if($inline !== null){
					$ratio = Surface::DARK->getContrastRatio($inline);
					if($ratio < $this->minContrastRatio){
						throw InvalidThemeException::at(
							"chat-prefix",
							sprintf(
								"inline colour tag '%s' (%s) has contrast ratio %.2f on DARK surface (minimum %.2f)",
								$inline->getInlineTag(),
								$inline->value,
								$ratio,
								$this->minContrastRatio
							)
						);
					}
				}
			}
			if($unknownTags !== []){
				throw InvalidThemeException::at("chat-prefix", "contains unknown tags: " . implode(", ", array_keys($unknownTags)));
			}
		}

		$this->dark->validateFor(Surface::DARK, "dark", $this->minContrastRatio);
		$this->light->validateFor(Surface::LIGHT, "light", $this->minContrastRatio);
	}

	public static function DEFAULT() : self{
		return self::$default ??= new self(
			brandName: "Server",
			chatPrefix: Tag::BRAND->value . " " . Tag::DIM->value . "»" . Tag::RESET->value . " ",
			dark: SurfacePalette::DEFAULT_DARK(),
			light: SurfacePalette::DEFAULT_LIGHT()
		);
	}

	public function with(
		?string $brandName = null,
		?string $chatPrefix = null,
		?SurfacePalette $dark = null,
		?SurfacePalette $light = null,
		?float $minContrastRatio = null
	) : self{
		return new self(
			brandName: $brandName ?? $this->brandName,
			chatPrefix: $chatPrefix ?? $this->chatPrefix,
			dark: $dark ?? $this->dark,
			light: $light ?? $this->light,
			minContrastRatio: $minContrastRatio ?? $this->minContrastRatio
		);
	}

	public function isKnownTag(string $tag) : bool{
		if(Tag::tryFrom($tag) !== null || TextColor::tryFromInlineTag($tag) !== null){
			return true;
		}
		return str_starts_with($tag, "<") && str_ends_with($tag, ">") && $this->dark->colors->has(substr($tag, 1, -1));
	}

	public function getPalette(Surface $surface) : SurfacePalette{
		return match($surface){
			Surface::DARK => $this->dark,
			Surface::LIGHT => $this->light,
		};
	}

	/**
	 * @return array<string, string> tag value => rendered Minecraft codes
	 */
	public function getTagTable(Surface $surface) : array{
		return $this->getPalette($surface)->getTagTable();
	}

	/**
	 * Decodes a serialized theme array (such as a cross-plugin payload or YAML config) into a validated {@see Theme}.
	 *
	 * @param array<mixed> $data
	 */
	public static function fromArray(array $data) : self{
		$defaults = self::DEFAULT();

		$brandName = $defaults->brandName;
		if(array_key_exists("brand-name", $data)){
			$rawBrandName = $data["brand-name"];
			if(!is_string($rawBrandName)){
				throw InvalidThemeException::at("brand-name", "must be a string, got " . get_debug_type($rawBrandName));
			}
			$brandName = $rawBrandName;
		}
		if($brandName === ""){
			throw InvalidThemeException::at("brand-name", "must not be empty");
		}

		$chatPrefix = $defaults->chatPrefix;
		if(array_key_exists("chat-prefix", $data)){
			$rawChatPrefix = $data["chat-prefix"];
			if(!is_string($rawChatPrefix)){
				throw InvalidThemeException::at("chat-prefix", "must be a string, got " . get_debug_type($rawChatPrefix));
			}
			$chatPrefix = $rawChatPrefix;
		}

		$minContrastRatio = $defaults->minContrastRatio;
		if(array_key_exists("min-contrast-ratio", $data)){
			$rawContrast = $data["min-contrast-ratio"];
			if(!is_int($rawContrast) && !is_float($rawContrast)){
				throw InvalidThemeException::at("min-contrast-ratio", "must be a number, got " . get_debug_type($rawContrast));
			}
			$minContrastRatio = (float) $rawContrast;
		}

		$darkDefaults = SurfacePalette::DEFAULT_DARK()->with(brand: TextFormat::BOLD . TextColor::WHITE->value . $brandName);
		$lightDefaults = SurfacePalette::DEFAULT_LIGHT()->with(brand: TextFormat::BOLD . TextColor::BLACK->value . $brandName);

		return new self(
			$brandName,
			$chatPrefix,
			self::decodePalette(self::mappingField($data, "dark"), $darkDefaults, "dark"),
			self::decodePalette(self::mappingField($data, "light"), $lightDefaults, "light"),
			$minContrastRatio
		);
	}

	/**
	 * Serializes this theme to a shading-safe native array suitable for {@see self::fromArray()}.
	 *
	 * @return array{
	 *     brand-name: non-empty-string,
	 *     chat-prefix: string,
	 *     min-contrast-ratio: float,
	 *     dark: array{brand: string, tones: array<string, string>, colors: array<string, string>},
	 *     light: array{brand: string, tones: array<string, string>, colors: array<string, string>}
	 * }
	 */
	public function toArray() : array{
		return [
			"brand-name" => $this->brandName,
			"chat-prefix" => $this->chatPrefix,
			"min-contrast-ratio" => $this->minContrastRatio,
			"dark" => self::encodePalette($this->dark),
			"light" => self::encodePalette($this->light),
		];
	}

	/**
	 * @return array{brand: string, tones: array<string, string>, colors: array<string, string>}
	 */
	private static function encodePalette(SurfacePalette $palette) : array{
		$colors = [];
		foreach($palette->colors->getTagNames() as $name){
			$color = $palette->colors->get($name);
			if($color !== null){
				$colors[$name] = $color->getCanonicalName();
			}
		}

		return [
			"brand" => $palette->brand,
			"tones" => [
				"plain" => $palette->tones->plain->getCanonicalName(),
				"dim" => $palette->tones->dim->getCanonicalName(),
				"value" => $palette->tones->value->getCanonicalName(),
				"ok" => $palette->tones->ok->getCanonicalName(),
				"error" => $palette->tones->error->getCanonicalName(),
				"warning" => $palette->tones->warning->getCanonicalName(),
			],
			"colors" => $colors,
		];
	}

	/**
	 * @param array<mixed> $data
	 */
	private static function decodePalette(array $data, SurfacePalette $defaults, string $path) : SurfacePalette{
		$brand = $defaults->brand;
		if(array_key_exists("brand", $data)){
			$rawBrand = $data["brand"];
			if(!is_string($rawBrand)){
				throw InvalidThemeException::at("$path.brand", "must be a string, got " . get_debug_type($rawBrand));
			}
			$brand = $rawBrand;
		}

		return new SurfacePalette(
			$brand,
			self::decodeTones(self::mappingField($data, "tones", "$path.tones"), $defaults->tones, "$path.tones"),
			self::decodeColors(self::mappingField($data, "colors", "$path.colors"), $defaults->colors, "$path.colors")
		);
	}

	/**
	 * @param array<mixed> $data
	 */
	private static function decodeTones(array $data, TonePalette $defaults, string $path) : TonePalette{
		return new TonePalette(
			plain: self::colorField($data, "plain", $defaults->plain, $path),
			dim: self::colorField($data, "dim", $defaults->dim, $path),
			value: self::colorField($data, "value", $defaults->value, $path),
			ok: self::colorField($data, "ok", $defaults->ok, $path),
			error: self::colorField($data, "error", $defaults->error, $path),
			warning: self::colorField($data, "warning", $defaults->warning, $path)
		);
	}

	/**
	 * @param array<mixed> $data
	 */
	private static function decodeColors(array $data, ColorPalette $defaults, string $path) : ColorPalette{
		$colors = $defaults;
		foreach($data as $key => $raw){
			if(!is_string($key)){
				throw InvalidThemeException::at($path, "colour tag key must be a string");
			}
			if(!is_string($raw)){
				throw InvalidThemeException::at("$path.$key", "must be a colour string, got " . get_debug_type($raw));
			}
			$parsed = TextColor::tryParse($raw) ?? throw InvalidThemeException::at("$path.$key", "unknown colour '$raw'");
			try{
				$colors = $colors->with($key, $parsed);
			}catch(InvalidThemeException $e){
				throw InvalidThemeException::at("$path.$key", $e->getMessage());
			}
		}
		return $colors;
	}

	/**
	 * @param array<mixed> $data
	 * @return array<mixed>
	 */
	private static function mappingField(array $data, string $key, ?string $path = null) : array{
		if(!array_key_exists($key, $data)){
			return [];
		}
		$value = $data[$key];
		if(!is_array($value)){
			throw InvalidThemeException::at($path ?? $key, "must be a mapping, got " . get_debug_type($value));
		}
		return $value;
	}

	/**
	 * @param array<mixed> $data
	 */
	private static function colorField(array $data, string $key, TextColor $default, string $path) : TextColor{
		if(!array_key_exists($key, $data)){
			return $default;
		}
		$raw = $data[$key];
		if(!is_string($raw)){
			throw InvalidThemeException::at("$path.$key", "must be a colour string, got " . get_debug_type($raw));
		}
		return TextColor::tryParse($raw) ?? throw InvalidThemeException::at("$path.$key", "unknown colour '$raw'");
	}

	/**
	 * @return array<string, string> tag value => plain text
	 */
	public function getStripTable() : array{
		$table = [];
		foreach(Tag::cases() as $tag){
			$table[$tag->value] = $tag === Tag::BRAND ? $this->brandName : "";
		}
		foreach($this->dark->colors->getTagNames() as $name){
			$table["<$name>"] = "";
		}
		foreach(TextColor::cases() as $color){
			$table[$color->getInlineTag()] = "";
		}
		return $table;
	}
}