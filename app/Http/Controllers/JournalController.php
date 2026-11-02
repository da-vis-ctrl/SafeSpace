<?php

namespace App\Http\Controllers;

use App\Http\Requests\JournalEntryRequest;
use App\Models\JournalEntry;
use App\Support\StudentArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PRIVACY: the journal is owner-only with NO exceptions (not moderators,
 * counsellors or admins), and it is never sent to the safety scanner.
 */
class JournalController extends Controller
{
    /** The student's own entries, newest first, 10 per page. */
    public function index(Request $request): View
    {
        $this->studentsOnly($request);

        $entries = JournalEntry::query()
            ->where('user_id', $request->user()->id)   // only this student's entries
            ->latest()
            ->paginate(10);

        return view('journal.index', ['entries' => $entries]);
    }

    public function create(Request $request): View
    {
        $this->studentsOnly($request);

        return view('journal.create');
    }

    public function store(JournalEntryRequest $request): RedirectResponse
    {
        $entry = new JournalEntry($request->validated());
        $entry->user_id = $request->user()->id;   // set by the server, never by the form
        $entry->save();

        return redirect()->route('journal.show', $entry)
            ->with('status', 'Your entry has been saved.');
    }

    public function show(Request $request, JournalEntry $journalEntry): View
    {
        $this->ownerOnly($request, $journalEntry, 'view');

        return view('journal.show', ['entry' => $journalEntry]);
    }

    public function edit(Request $request, JournalEntry $journalEntry): View
    {
        $this->ownerOnly($request, $journalEntry, 'update');

        return view('journal.edit', ['entry' => $journalEntry]);
    }

    public function update(JournalEntryRequest $request, JournalEntry $journalEntry): RedirectResponse
    {
        $this->ownerOnly($request, $journalEntry, 'update');

        $journalEntry->update($request->validated());

        return redirect()->route('journal.show', $journalEntry)
            ->with('status', 'Your changes have been saved.');
    }

    public function destroy(Request $request, JournalEntry $journalEntry): RedirectResponse
    {
        $this->ownerOnly($request, $journalEntry, 'delete');

        $request->validateWithBag('delete', [
            'confirm' => ['accepted'],
        ], [
            'confirm.accepted' => 'Tick the box to confirm you want to delete this entry.',
        ]);

        $journalEntry->delete();

        return redirect()->route('journal.index')
            ->with('status', 'The entry has been deleted.');
    }

    private function studentsOnly(Request $request): void
    {
        abort_unless(StudentArea::allows($request->user()), 403);
    }

    /**
     * Someone else's entry gets "404 Not Found", not "403 Forbidden":
     * a 403 would confirm that the entry exists.
     */
    private function ownerOnly(Request $request, JournalEntry $entry, string $ability): void
    {
        $this->studentsOnly($request);

        abort_unless($request->user()->can($ability, $entry), 404);
    }
}