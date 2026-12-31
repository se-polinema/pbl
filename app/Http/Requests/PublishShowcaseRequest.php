<?php

namespace App\Http\Requests;

use App\Rules\SafeHttpsUrl;
use Illuminate\Foundation\Http\FormRequest;

class PublishShowcaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('showcase.curate', $this->route('project'));
    }

    public function rules(): array
    {
        return [
            'tagline'         => ['nullable', 'string', 'max:255'],
            'cover_image_url' => ['nullable', 'string', 'max:2048', new SafeHttpsUrl],
            'story'              => ['nullable', 'array:problem,solution,impact,tech_stack'],
            'story.problem'      => ['nullable', 'string', 'max:5000'],
            'story.solution'     => ['nullable', 'string', 'max:5000'],
            'story.impact'       => ['nullable', 'string', 'max:5000'],
            'story.tech_stack'   => ['nullable', 'array', 'list', 'max:20'],
            'story.tech_stack.*' => ['string', 'max:50'],
        ];
    }
}
