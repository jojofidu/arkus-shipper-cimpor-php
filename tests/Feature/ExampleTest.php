<?php

test('the root url leads to my account', function () {
    $this->get(route('home'))->assertRedirect('/myaccount');
});

test('unknown pages render the custom not found page', function () {
    $this->get('/this-page-does-not-exist')
        ->assertNotFound()
        ->assertSee('Page not found');
});
