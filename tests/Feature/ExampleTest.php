<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The home page forwards visitors to the catalog.
     */
    public function test_the_application_redirects_home_to_the_catalog(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/catalog');
    }
}
