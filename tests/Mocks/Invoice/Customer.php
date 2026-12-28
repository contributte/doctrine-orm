<?php declare(strict_types = 1);

namespace Tests\Mocks\Invoice;

use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\Id;

#[Entity]
class Customer implements InvoiceSubject
{

	#[Column(type: 'integer')]
	#[Id]
	private int $id;

	public function __construct(int $id)
	{
		$this->id = $id;
	}

	public function getId(): int
	{
		return $this->id;
	}

}
