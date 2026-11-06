<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BatchEvaluationAnswer;
use App\Models\ChecklistCategory;
use App\Models\ChecklistQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChecklistQuestionController extends Controller
{
    public function store(Request $request, ChecklistCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string'],
            'details' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'parent_id' => ['nullable', 'integer', 'exists:checklist_questions,id'],
        ]);

        $parentId = $validated['parent_id'] ?? null;

        if ($parentId) {
            $parent = $category->questions()->find($parentId);
            if (! $parent) {
                return back()->withErrors(['parent_id' => 'Pertanyaan induk tidak valid.']);
            }

            // Batas maksimal hirarki: 2 tingkat (Parent -> Child).
            // Poin-poin strip (-) dimasukkan langsung pada field Rincian Child.
            if ($parent->parent_id !== null) {
                return back()->withErrors(['parent_id' => 'Maksimal hirarki adalah 2 tingkat (Parent dan Child). Poin rincian strip (-) dimasukkan langsung pada field Rincian Child.']);
            }
        }

        $nextOrderNo = (int) $category->questions()
            ->where('parent_id', $parentId)
            ->max('order_no') + 1;

        $question = $category->questions()->create([
            'parent_id' => $parentId,
            'order_no' => $nextOrderNo,
            'question' => $validated['question'],
            'details' => $parentId ? ($validated['details'] ?? null) : null,
            'status' => $validated['status'],
        ]);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'create_checklist_question',
            'action_label' => 'Add Checklist Question',
            'target_type' => 'ChecklistQuestion',
            'target_id' => $question->id,
            'details' => "Added " . ($parentId ? "sub-question" : "question") . " to [{$category->code}]: \"{$question->question}\" (Status: {$question->status})",
            'ip_address' => $request->ip(),
        ]);

        $message = $parentId ? 'Sub-question successfully added.' : 'Question successfully added.';

        $category->load('productionLine');

        return redirect()
            ->route('checklist-config.index', ['line' => $category->productionLine, 'category' => $category])
            ->with('status', $message);
    }

    public function update(Request $request, ChecklistQuestion $question): RedirectResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string'],
            'details' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $oldQuestion = $question->question;
        $oldStatus = $question->status;

        $question->update([
            'question' => $validated['question'],
            'details' => $question->parent_id !== null ? ($validated['details'] ?? null) : null,
            'status' => $validated['status'],
        ]);

        $category = $question->category()->with('productionLine')->first();

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'edit_checklist_question',
            'action_label' => 'Edit Checklist Question',
            'target_type' => 'ChecklistQuestion',
            'target_id' => $question->id,
            'details' => "Updated question in [{$category?->code}]: \"{$oldQuestion}\" → \"{$question->question}\" (Status: {$oldStatus} → {$question->status})",
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('checklist-config.index', ['line' => $category->productionLine, 'category' => $category])
            ->with('status', 'Question successfully updated.');
    }

    public function destroy(ChecklistQuestion $question): RedirectResponse
    {
        $category = $question->category()->with('productionLine')->first();

        // Prevent data corruption: check if question or its sub-questions have recorded batch answers
        $questionIds = $question->children()->pluck('id')->push($question->id);
        $hasAnswers = BatchEvaluationAnswer::whereIn('checklist_question_id', $questionIds)->exists();

        if ($hasAnswers) {
            return redirect()
                ->route('checklist-config.index', ['line' => $category->productionLine, 'category' => $category])
                ->with('error', 'Pertanyaan tidak dapat dihapus karena sudah memiliki riwayat jawaban pada batch evaluasi. Nonaktifkan status pertanyaan sebagai gantinya.');
        }

        $qText = $question->question;
        $qId = $question->id;

        $question->delete();

        ActivityLog::create([
            'user_id' => request()->user()?->id,
            'action' => 'delete_checklist_question',
            'action_label' => 'Delete Checklist Question',
            'target_type' => 'ChecklistQuestion',
            'target_id' => $qId,
            'details' => "Deleted question from [{$category?->code}]: \"{$qText}\"",
            'ip_address' => request()->ip(),
        ]);

        return redirect()
            ->route('checklist-config.index', ['line' => $category->productionLine, 'category' => $category])
            ->with('status', 'Question successfully deleted.');
    }

    public function toggleStatus(ChecklistQuestion $question): RedirectResponse
    {
        $newStatus = $question->status === 'active' ? 'inactive' : 'active';
        $question->update([
            'status' => $newStatus,
        ]);

        $category = $question->category()->with('productionLine')->first();

        ActivityLog::create([
            'user_id' => request()->user()?->id,
            'action' => 'toggle_checklist_question',
            'action_label' => 'Toggle Question Status',
            'target_type' => 'ChecklistQuestion',
            'target_id' => $question->id,
            'details' => "Toggled status of question #{$question->id} in [{$category?->code}] to \"{$newStatus}\"",
            'ip_address' => request()->ip(),
        ]);

        return redirect()
            ->route('checklist-config.index', ['line' => $category->productionLine, 'category' => $category])
            ->with('status', 'Question status successfully updated.');
    }
}
