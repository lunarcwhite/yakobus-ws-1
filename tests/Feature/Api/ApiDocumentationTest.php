<?php

test('interactive api docs endpoint returns 200 and renders scalar html view', function () {
    $response = $this->get('/docs/api');

    $response->assertStatus(200);
    $response->assertSee('id="api-reference"', false);
    $response->assertSee('scalar/api-reference', false);
    $response->assertSee(route('api.docs.spec'), false);
});

test('openapi specification endpoint returns 200 with text/yaml content type and valid openapi header', function () {
    $response = $this->get('/docs/api/openapi.yaml');

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'text/yaml; charset=utf-8');
    $response->assertHeader('Access-Control-Allow-Origin', '*');

    $file = $response->getFile();
    expect($file->isFile())->toBeTrue();
    $content = file_get_contents($file->getPathname());
    expect(str_contains($content, 'openapi: 3.0.3'))->toBeTrue();
    expect(str_contains($content, 'Yakobus Workspace 1 (WS-1)'))->toBeTrue();
    expect(str_contains($content, 'Webhook WS-4 (HR)'))->toBeTrue();
    expect(str_contains($content, 'Webhook WS-2 (Ekskul & Binpres)'))->toBeTrue();
    expect(str_contains($content, 'Single Sign-On (SSO)'))->toBeTrue();
});
