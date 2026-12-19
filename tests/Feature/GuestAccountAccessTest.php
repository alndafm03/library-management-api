<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GuestAccountAccessTest extends TestCase
{
    public static function accountEndpoints(): array
    {
        return [
            'profile' => ['/api/profile'],
            'favorites' => ['/api/favorites'],
            'cart' => ['/api/cart'],
            'order history' => ['/api/orders'],
            'purchases' => ['/api/purchases'],
            'borrowings' => ['/api/borrowings'],
        ];
    }

    public function test_guests_can_reach_the_health_endpoint(): void
    {
        $this->get('/up')->assertOk();
    }

    #[DataProvider('accountEndpoints')]
    public function test_guests_receive_a_json_authentication_error(string $uri): void
    {
        $this->getJson($uri)
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }
}
