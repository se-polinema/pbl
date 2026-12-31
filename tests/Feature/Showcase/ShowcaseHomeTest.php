<?php

use App\Models\ProjectShowcase;
use App\Models\Project;

it('passes featured and trending projects to the showcase home page', function () {
    $project = Project::factory()->create(['visibility' => 'featured']);
    ProjectShowcase::factory()->featured()->create(['project_id' => $project->id]);

    $this->get(route('showcase.home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Public/Showcase/Home')
            ->has('featured', 1)
            ->has('trending', 1));
});

// The Vite build has no runtime template compiler, so a component declared with
// a `template:` string renders nothing.
it('renders project cards from a compiled single-file component', function () {
    $home = file_get_contents(resource_path('js/Pages/Public/Showcase/Home.vue'));

    expect($home)->toContain("from '@/Components/Showcase/ProjectCard.vue'");

    foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('js')) as $file) {
        expect(preg_match('/^\s*template:\s*[`\'"]/m', $file->getContents()))
            ->toBe(0, $file->getRelativePathname().' declares a runtime template');
    }
});
