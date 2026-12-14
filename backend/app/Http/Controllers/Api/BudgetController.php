<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BudgetWeek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BudgetController extends Controller
{
    public function show(Request $request, $weekStart)
    {
        $user = $request->user();

        $budgetWeek = $user->budgetWeeks()
            ->with('budgetEntries')
            ->where('week_start', $weekStart)
            ->first();

        if (! $budgetWeek) {
            return response()->json([
                'week_start' => $weekStart,
                'starting_cash' => 0,
                'budget_entries' => [],
            ]);
        }

        return response()->json([
            'id' => $budgetWeek->id,
            'week_start' => $budgetWeek->week_start->format('Y-m-d'),
            'starting_cash' => $budgetWeek->starting_cash,
            'budget_entries' => $budgetWeek->budgetEntries->map(function ($entry) {
                return [
                    'id' => $entry->id,
                    'entry_date' => $entry->entry_date->format('Y-m-d'),
                    'type' => $entry->type,
                    'description' => $entry->description,
                    'amount' => $entry->amount,
                ];
            }),
        ]);
    }

    public function update(Request $request, $weekStart)
    {
        $user = $request->user();

        $validated = $request->validate([
            'starting_cash' => ['sometimes', 'numeric'],
            'budget_entries' => ['sometimes', 'array'],
            'budget_entries.*.entry_date' => ['required_with:budget_entries', 'date'],
            'budget_entries.*.type' => ['required_with:budget_entries', 'string', 'in:income,expense'],
            'budget_entries.*.description' => ['nullable', 'string'],
            'budget_entries.*.amount' => ['required_with:budget_entries', 'numeric'],
        ]);

        return DB::transaction(function () use ($user, $weekStart, $validated) {
            $budgetWeek = BudgetWeek::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'week_start' => $weekStart,
                ],
                [
                    'starting_cash' => $validated['starting_cash'] ?? 0,
                ]
            );

            if (isset($validated['budget_entries'])) {
                $budgetWeek->budgetEntries()->delete();

                foreach ($validated['budget_entries'] as $entry) {
                    $budgetWeek->budgetEntries()->create([
                        'entry_date' => $entry['entry_date'],
                        'type' => $entry['type'],
                        'description' => $entry['description'] ?? '',
                        'amount' => $entry['amount'],
                    ]);
                }
            }

            $budgetWeek->load('budgetEntries');

            return response()->json([
                'id' => $budgetWeek->id,
                'week_start' => $budgetWeek->week_start->format('Y-m-d'),
                'starting_cash' => $budgetWeek->starting_cash,
                'budget_entries' => $budgetWeek->budgetEntries->map(function ($entry) {
                    return [
                        'id' => $entry->id,
                        'entry_date' => $entry->entry_date->format('Y-m-d'),
                        'type' => $entry->type,
                        'description' => $entry->description,
                        'amount' => $entry->amount,
                    ];
                }),
            ]);
        });
    }
}
