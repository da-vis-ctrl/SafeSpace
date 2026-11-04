<?php

namespace App\Http\Controllers;

use App\Models\SafetyPlan;
use App\Support\StudentArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** A personal "when I'm struggling" plan. Owner only, encrypted, never screened. */
class SafetyPlanController extends Controller
{
    public function show(Request $request): View
    {
        abort_unless(StudentArea::allows($request->user()), 403);

        return view('safety-plan.show', [
            'plan' => SafetyPlan::where('user_id', $request->user()->id)->first() ?? new SafetyPlan(),
            'sections' => config('safespace.safety_plan_sections'),
            'editing' => $request->boolean('edit'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(StudentArea::allows($request->user()), 403);

        $rules = array_fill_keys(SafetyPlan::SECTIONS, ['nullable', 'string', 'max:2000']);
        $data = $request->validate($rules);

        $plan = SafetyPlan::where('user_id', $request->user()->id)->first() ?? new SafetyPlan();
        $plan->fill($data);
        $plan->user()->associate($request->user());
        $plan->save();

        return redirect()->route('safety-plan.show')->with('status', 'Your safety plan has been saved. Only you can see it.');
    }
}
