<?php declare(strict_types = 1);

namespace Tests\Mocks\Subscriber;

final class NoEventsSubscriber extends AbstractOnClearSubscriber
{

	/**
	 * @return string[]
	 */
	public function getSubscribedEvents(): array
	{
		return [];
	}

}
