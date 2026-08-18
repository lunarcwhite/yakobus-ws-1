<?php

test('login route redirects to filament admin login', function () {
    $response = $this->get('/admin/login');

    $response->assertStatus(200);
});
