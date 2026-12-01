<?php

test('the application defaults guests to student sign in and keeps role URLs direct', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
    $this->get('/login')->assertRedirect('/login/student');
    $this->get('/login/student')->assertOk()->assertSee('Student Sign In')->assertDontSee('Admin');
    $this->get('/login/coordinator')->assertOk()->assertSee('Coordinator Sign In');
    $this->get('/login/supervisor')->assertOk()->assertSee('Supervisor Sign In');
    $this->get('/login/admin')->assertNotFound();
    $this->post('/login/admin', [
        'email' => 'admin@example.test',
        'password' => 'password',
    ])->assertNotFound();
});
