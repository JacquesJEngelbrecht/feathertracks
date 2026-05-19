<?php

declare(strict_types=1);

it('returns a successful response from the root path', function () {
    $this->get('/')->assertStatus(200);
});
