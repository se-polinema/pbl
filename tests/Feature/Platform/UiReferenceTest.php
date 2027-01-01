<?php

/* PRD-06, DS-20: the component reference page exists only in the local environment. */

beforeEach(fn () => config(['inertia.ssr.enabled' => false]));

it('does not serve the component reference outside local', function (string $environment) {
    $this->app['env'] = $environment;

    $this->get('/_ui')->assertNotFound();
})->with(['testing', 'production']);

it('serves the component reference in local', function () {
    $this->app['env'] = 'local';

    $this->get('/_ui')->assertOk()->assertInertia(fn ($page) => $page->component('Dev/Ui'));
});
