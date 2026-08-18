<?php

test('login route redirects to filament admin login', function () {
    $response = $this->get('/login');

    $response->assertRedirect('/admin/login');
});

