<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\PblBlock;
use App\Services\BlockCloneService;
use App\Support\Uuid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BlockCloneController extends Controller
{
    public function __construct(private BlockCloneService $service) {}

    public function store(Request $request, PblBlock $pblBlock)
    {
        Gate::authorize('clone', [$pblBlock, AcademicTerm::find(Uuid::orNull($request->input('academic_term_id')))]);

        $request->validate([
            'academic_term_id' => 'bail|required|uuid|exists:academic_terms,id',
            'name'             => 'nullable|string|max:255',
        ]);

        try {
            $newBlock = $this->service->clone(
                $pblBlock,
                AcademicTerm::findOrFail($request->academic_term_id),
                $request->input('name')
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return redirect()->route('blocks.show', $newBlock)
            ->with('success', 'Blok berhasil di-clone ke semester baru.');
    }
}
