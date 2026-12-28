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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network;

use Closure;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network\codec\MessageCodec;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network\codec\MessageDecodeException;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\join\network\message\Message;
use Logger;

/**
 * Sends and receives {@see Message messages}. The matchmaking service can use it too, with one for each server.
 */
final class NetworkConnection{

	/** @var array<class-string<Message>, list<Closure(Message) : void>> */
	private array $handlers = [];

	public function __construct(
		private readonly MessageChannel $channel,
		private readonly Logger $logger,
		private readonly MessageCodec $codec = new MessageCodec()
	){
	}

	/**
	 * Calls a function whenever a message of a class arrives.
	 *
	 * @template TMessage of Message
	 *
	 * @param class-string<TMessage>   $class
	 * @param Closure(TMessage) : void $handler
	 */
	public function addHandler(string $class, Closure $handler) : self{
		$this->handlers[$class][] = static function(Message $message) use ($class, $handler) : void{
			if($message instanceof $class){
				$handler($message);
			}
		};

		return $this;
	}

	public function send(Message $message) : void{
		$this->channel->send($this->codec->encode($message));
	}

	/**
	 * Call it on the main thread with each message that arrives. Those that are not valid are logged and ignored.
	 */
	public function receive(string $contents) : void{
		try{
			$message = $this->codec->decode($contents);
		}catch(MessageDecodeException $e){
			$this->logger->warning("Ignored a message: " . $e->getMessage());
			return;
		}

		foreach($this->handlers[$message::class] ?? [] as $handler){
			$handler($message);
		}
	}
}