<?php

declare(strict_types=1);

it('reports health as ok', function () {
    $this->getJson('/api/health')
        ->assertOk()
        ->assertJson(['ok' => true]);
});

it('creates an example via the crm endpoint', function () {
    $response = $this->postJson('/api/crm/examples', [
        'name' => 'Widget',
    ]);

    $response
        ->assertStatus(201)
        ->assertJson(['ok' => true])
        ->assertJsonPath('result.id', fn ($id) => is_string($id) && $id !== '');

    $this->assertDatabaseHas('examples', [
        'name' => 'Widget',
    ]);
});

it('rejects an invalid example payload with a 422 error response', function () {
    $this->postJson('/api/crm/examples', [])
        ->assertStatus(422)
        ->assertJson([
            'ok' => false,
            'error_code' => 422,
        ])
        ->assertJsonPath('errors.name', fn ($messages) => is_array($messages) && $messages !== []);
});
