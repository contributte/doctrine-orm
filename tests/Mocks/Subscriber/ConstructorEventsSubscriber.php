<?php declare(strict_types = 1);

namespace Tests\Mocks\Subscriber;

use Doctrine\ORM\Events;

final class ConstructorEventsSubscriber extends AbstractOnClearSubscriber
{

	/** @var string[] */
	private array $subscribedEvents;

	public function __construct()
	{
		$this->subscribedEvents = [Events::onClear];
	}

	/**
	 * @return string[]
	 */
	public function getSubscribedEvents(): array
	{
		return $this->subscribedEvents;
	}

}
