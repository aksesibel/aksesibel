<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ExampleTest extends DuskTestCase
{
    /**
     * Beranda publik dapat dibuka.
     */
    public function test_basic_example(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->waitForText('Kenali aksesnya.')
                ->assertSee('Kenali aksesnya.')
                ->assertTitleContains('Aksesibel');
        });
    }
}
