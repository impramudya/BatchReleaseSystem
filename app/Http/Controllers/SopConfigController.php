<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ProductionLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SopConfigController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(
            in_array($request->user()?->role, ['Supervisor', 'System Administrator', 'Super Admin'], true),
            403,
            'Only Supervisor or System Administrator can access SOP configuration.'
        );

        $lines = ProductionLine::leaves()
            ->with('parent')
            ->orderBy('id')
            ->get();

        return view('sop-config.index', compact('lines'));
    }

    public function update(Request $request)
    {
        abort_unless(
            in_array($request->user()?->role, ['Supervisor', 'System Administrator', 'Super Admin'], true),
            403,
            'Only Supervisor or System Administrator can update SOP configuration.'
        );

        $validated = $request->validate([
            'sop_numbers' => ['required', 'array'],
            'sop_numbers.*' => ['required', 'string', 'max:100'],
        ]);

        $changes = [];

        foreach ($validated['sop_numbers'] as $id => $sopNumber) {
            $line = ProductionLine::find($id);
            if ($line && $line->sop_number !== $sopNumber) {
                $old = $line->sop_number;
                $line->update(['sop_number' => $sopNumber]);
                $displayName = $line->parent ? "{$line->parent->name} / {$line->name}" : $line->name;
                $changes[] = "{$displayName}: '{$old}' → '{$sopNumber}'";
            }
        }

        if (! empty($changes)) {
            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'update_sop_config',
                'action_label' => 'Update SOP Configuration',
                'target_type' => 'ProductionLine',
                'target_id' => null,
                'details' => 'Updated SOP numbers: ' . implode('; ', $changes),
                'ip_address' => $request->ip(),
            ]);
        }

        return redirect()
            ->route('sop-config.index')
            ->with('status', 'SOP configuration updated successfully.');
    }
}
