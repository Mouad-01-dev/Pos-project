<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The root entry point renders the animated SELLIO welcome page for guests.
     */
    public function test_root_shows_welcome_to_guests(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="welcome-app"', false)
            ->assertSee('BIENVENUE SUR SELLIO');
    }
}
