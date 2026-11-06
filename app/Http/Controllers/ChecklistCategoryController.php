<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BatchEvaluationAnswer;
use App\Models\ChecklistCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChecklistCategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'production_line_id' => ['required', 'integer', 'exists:production_lines,id'],
            'code' => [
                'required', 'string', 'max:10',
                Rule::unique('checklist_categories', 'code')
                    ->where(fn ($query) => $query->where('production_line_id', $request->production_line_id)),
            ],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'code.unique' => 'Kode kategori ini sudah dipakai di line yang sama, gunakan kode lain.',
            'production_line_id.required' => 'Pilih line produksi terlebih dahulu.',
        ]);

        $category = ChecklistCategory::create($validated);
        $category->load('productionLine');

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'create_checklist_category',
            'action_label' => 'Add Checklist Category',
            'target_type' => 'ChecklistCategory',
            'target_id' => $category->id,
            'details' => "Added category [{$category->code}] \"{$category->name}\" for line: " . ($category->productionLine?->name ?? 'Line #' . $category->production_line_id),
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('checklist-config.index', ['line' => $category->productionLine, 'category' => $category])
            ->with('status', 'Evaluation category successfully added.');
    }

    public function update(Request $request, ChecklistCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'code' => [
                'required', 'string', 'max:10',
                Rule::unique('checklist_categories', 'code')
                    ->where(fn ($query) => $query->where('production_line_id', $category->production_line_id))
                    ->ignore($category->id),
            ],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'code.unique' => 'This category code is already used in this production line. Please choose another code.',
        ]);

        $oldName = $category->name;
        $oldCode = $category->code;

        $category->update($validated);
        $category->load('productionLine');

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'edit_checklist_category',
            'action_label' => 'Edit Checklist Category',
            'target_type' => 'ChecklistCategory',
            'target_id' => $category->id,
            'details' => "Updated category [{$oldCode}] \"{$oldName}\" → [{$category->code}] \"{$category->name}\"",
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('checklist-config.index', ['line' => $category->productionLine, 'category' => $category])
            ->with('status', 'Evaluation category successfully updated.');
    }

    public function destroy(ChecklistCategory $category): RedirectResponse
    {
        $line = $category->productionLine;

        // Prevent data corruption: check if any question in this category has recorded batch answers
        $hasAnswers = BatchEvaluationAnswer::whereIn(
            'checklist_question_id',
            $category->questions()->pluck('id')
        )->exists();

        if ($hasAnswers) {
            return redirect()
                ->route('checklist-config.index', ['line' => $line, 'category' => $category])
                ->with('error', 'Kategori tidak dapat dihapus karena sudah memiliki riwayat jawaban pada batch evaluasi.');
        }

        $catName = $category->name;
        $catCode = $category->code;
        $catId = $category->id;

        $category->delete();

        ActivityLog::create([
            'user_id' => request()->user()?->id,
            'action' => 'delete_checklist_category',
            'action_label' => 'Delete Checklist Category',
            'target_type' => 'ChecklistCategory',
            'target_id' => $catId,
            'details' => "Deleted category [{$catCode}] \"{$catName}\"",
            'ip_address' => request()->ip(),
        ]);

        return redirect()
            ->route('checklist-config.index', ['line' => $line])
            ->with('status', 'Evaluation category and its questions were successfully deleted.');
    }
}
