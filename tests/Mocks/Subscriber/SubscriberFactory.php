<?php declare(strict_types = 1);

namespace Tests\Mocks\Subscriber;

use Doctrine\Common\EventSubscriber;
use Tests\Mocks\DummyOnClearSubscriber;

final class SubscriberFactory
{

	public static function create(): EventSubscriber
	{
		return new DummyOnClearSubscriber();
	}

	public static function createAbstract(): AbstractOnClearSubscriber
	{
		return new ConstructorEventsSubscriber();
	}

}
