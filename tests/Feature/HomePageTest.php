<?php

it('shows the SafeSpace home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('SafeSpace')
        ->assertSee('not an emergency service');
});