
<?php

test('guest users are redirected to login when accessing dashboard', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
});
