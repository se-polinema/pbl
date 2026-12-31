<?php

use App\Models\Project;
use App\Models\ProjectShowcase;

it('matches project titles regardless of letter case', function (string $term) {
    foreach (['Smart Campus Parking', 'Library Catalogue'] as $title) {
        $project = Project::factory()->create(['title' => $title, 'visibility' => 'public']);
        ProjectShowcase::factory()->create(['project_id' => $project->id]);
    }

    $this->get(route('showcase.browse', ['search' => $term]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('projects.data', 1)
            ->where('projects.data.0.title', 'Smart Campus Parking'));
})->with(['lower case' => 'campus', 'upper case' => 'CAMPUS', 'mixed case' => 'sMaRt']);
