<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AlertRuleController
{
    private const FIELDS = ['active', 'kind', 'max_risk', 'min_expected_percent', 'frequency'];

    public function show(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();

        return [
            'rule' => $user->alertRule?->only(self::FIELDS),
            'alerts' => $user->alerts()->latest('sent_at')->limit(10)->get(['id', 'picks', 'gainers', 'sent_at']),
        ];
    }

    public function update(Request $request): array
    {
        $values = $request->validate([
            'active' => ['required', 'boolean'],
            'kind' => ['present', 'nullable', Rule::in(['etf', 'stock'])],
            'max_risk' => ['required', 'integer', 'between:1,5'],
            'min_expected_percent' => ['required', 'numeric', 'between:0,50'],
            'frequency' => ['required', Rule::in(['changes', 'weekly'])],
        ], ['min_expected_percent.*' => 'O ganho mínimo deve estar entre 0 e 50%.']);
        $request->user()->alertRule()->updateOrCreate([], $values);
        $request->user()->unsetRelation('alertRule');

        return $this->show($request);
    }
}
