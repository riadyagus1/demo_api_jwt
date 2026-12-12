<?php

test('shell pages render', function (string $path) {
    $this->get($path)->assertOk();
})->with(['/login', '/dashboard', '/items', '/categories', '/suppliers', '/transactions', '/users']);
