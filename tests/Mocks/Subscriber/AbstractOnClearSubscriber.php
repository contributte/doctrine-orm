<?php declare(strict_types = 1);

namespace Tests\Mocks\Subscriber;

use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Event\OnClearEventArgs;

abstract class AbstractOnClearSubscriber implements EventSubscriber
{

	/** @var OnClearEventArgs[] */
	public array $events = [];

	public function onClear(OnClearEventArgs $args): void
	{
		$this->events[] = $args;
	}

}
