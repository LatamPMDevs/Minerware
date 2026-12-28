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

namespace LatamPMDevs\minerware\command;

use LatamPMDevs\minerware\libs\_80843e1e7738c073\CortexPE\Commando\BaseSubCommand;
use LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\languages\Translator;
use LatamPMDevs\minerware\language\Messenger;

abstract class MinerwareSubCommand extends BaseSubCommand {

	protected readonly Translator $translator;

	/**
	 * @param list<string> $aliases
	 */
	public function __construct(
		protected readonly Messenger $messenger,
		string $name,
		private readonly string $descriptionKey,
		string $permission,
		array $aliases = []
	) {
		$this->translator = $messenger->getTranslator();
		parent::__construct($name, $this->translator->translate(null, $descriptionKey), $aliases);
		$this->setPermission($permission);
	}

	public function getDescriptionKey() : string {
		return $this->descriptionKey;
	}

	/**
	 * Registers the arguments, if there are any.
	 */
	protected function prepare() : void {
	}
}