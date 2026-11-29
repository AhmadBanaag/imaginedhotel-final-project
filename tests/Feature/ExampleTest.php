<?php

it('returns a successful response for public pages', function (string $routeName) {
    $this->get(route($routeName))->assertOk();
})->with([
    'landing' => 'landing',
    'signin' => 'signin',
    'rooms index' => 'rooms.index',
    'reservation create' => 'reservations.create',
    'reservation lookup' => 'reservations.lookup',
]);

it('requires a confirmed booking in session to view reservation confirmation', function () {
    $this->get(route('reservations.confirmation'))->assertNotFound();
});
