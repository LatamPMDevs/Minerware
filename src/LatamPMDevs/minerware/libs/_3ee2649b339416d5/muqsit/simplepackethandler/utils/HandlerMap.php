<?php

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\muqsit\simplepackethandler\utils;

use Closure;
use function count;
use function spl_object_id;

/**
 * The handlers of one direction, matched to packets by class. Packet ids are not used: on a multi-version server a
 * packet of an older protocol can have the id that another packet has in the current one.
 *
 * @template THandler of Closure
 */
final class HandlerMap{

	/** @var array<int, array{non-empty-list<non-empty-list<string>>, THandler}> */
	private array $handlers = [];

	/** @var array<class-string, list<THandler>> */
	private array $matches = [];

	/**
	 * @param THandler $handler
	 * @param non-empty-list<non-empty-list<string>> $groups
	 */
	public function add(Closure $handler, array $groups) : void{
		$this->handlers[spl_object_id($handler)] = [$groups, $handler];
		$this->matches = [];
	}

	public function remove(Closure $handler) : void{
		unset($this->handlers[spl_object_id($handler)]);
		$this->matches = [];
	}

	public function isEmpty() : bool{
		return count($this->handlers) === 0;
	}

	/**
	 * Returns the handlers that asked for this kind of packet, in the order they were added.
	 *
	 * @return list<THandler>
	 */
	public function match(object $packet) : array{
		return $this->matches[$packet::class] ?? $this->find($packet);
	}

	/**
	 * @return list<THandler>
	 */
	private function find(object $packet) : array{
		$found = [];
		foreach($this->handlers as [$groups, $handler]){
			if(Utils::matches($packet, $groups)){
				$found[] = $handler;
			}
		}
		return $this->matches[$packet::class] = $found;
	}
}