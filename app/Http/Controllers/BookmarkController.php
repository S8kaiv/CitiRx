<?php

namespace App\Http\Controllers;

use App\Models\AssessmentSession;
use App\Models\Question;
use App\Models\QuestionBookmark;
use App\Models\TosDomain;
use App\Services\BookmarkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookmarkController extends Controller
{
    public function __construct(
        protected BookmarkService $bookmarks,
    ) {}

    public function store(
        Request $request,
        Question $question
    ): RedirectResponse {
        $session = $this->practiceSessionFor(
            $request,
            $question
        );

        $this->bookmarks->add(
            $request->user(),
            $question
        );

        return $this->redirectAfterBookmark(
            $session,
            'Bookmark saved.'
        );
    }

    public function destroyQuestion(
        Request $request,
        Question $question
    ): RedirectResponse {
        $session = $this->practiceSessionFor(
            $request,
            $question
        );

        $this->bookmarks->remove(
            $request->user(),
            $question
        );

        return $this->redirectAfterBookmark(
            $session,
            'Bookmark removed.'
        );
    }

    public function updateNotes(
        Request $request,
        QuestionBookmark $bookmark
    ): RedirectResponse {
        abort_unless(
            $bookmark->user_id
                === $request->user()->user_id,
            403
        );

        $return = $this->returnToVault($request, $bookmark);
        $validator = Validator::make($request->only('personal_notes'), [
            'personal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return $return->withErrors($validator)->withInput([
                'note_bookmark' => $bookmark->bookmark_id,
                'personal_notes' => is_string($request->input('personal_notes'))
                    ? $request->input('personal_notes')
                    : '',
            ]);
        }

        $this->bookmarks->updateNotes($bookmark, $validator->validated()['personal_notes'] ?? null);

        return $return->with('status', 'Notes saved.');
    }

    public function destroy(
        Request $request,
        QuestionBookmark $bookmark
    ): RedirectResponse {
        abort_unless(
            $bookmark->user_id
                === $request->user()->user_id,
            403
        );

        $return = $this->returnToVault($request, $bookmark);
        $bookmark->delete();

        return $return->with('status', 'Bookmark removed.');
    }

    private function returnToVault(Request $request, QuestionBookmark $bookmark): RedirectResponse
    {
        $query = ['tab' => 'bookmarks'];
        $search = $request->query('q');

        if (is_string($search) && $search !== '' && mb_strlen($search) <= 200) {
            $query['q'] = $search;
        }

        $domainFilter = filter_var($request->query('domain'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($domainFilter !== false && TosDomain::query()->whereKey($domainFilter)->exists()) {
            $query['domain'] = $domainFilter;
        }

        foreach ($request->query() as $key => $value) {
            if ($key !== 'subjects_page' && ! preg_match('/^subject_[1-9][0-9]*$/D', $key)) {
                continue;
            }

            $page = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if ($page !== false) {
                $query[$key] = $page;
            }
        }

        $domainId = $bookmark->question?->competency?->domain_id;
        $fragment = $domainId === null ? '' : '#vault-domain-'.$domainId;

        return redirect(route('vault.index', $query).$fragment);
    }

    private function practiceSessionFor(
        Request $request,
        Question $question
    ): AssessmentSession {
        $validated = $request->validate([
            'practice_session_id' => [
                'required',
                'uuid',
            ],
        ]);

        $session = AssessmentSession::query()
            ->whereKey(
                $validated['practice_session_id']
            )
            ->where(
                'user_id',
                $request->user()->user_id
            )
            ->where('session_type', 'practice')
            ->firstOrFail();

        abort_unless(
            in_array(
                $question->question_id,
                $session->served_question_ids ?? [],
                true
            ),
            404
        );

        return $session;
    }

    private function redirectAfterBookmark(
        AssessmentSession $session,
        string $message
    ): RedirectResponse {
        $route = $session->completed_at === null
            ? 'practice.show'
            : 'practice.summary';

        return redirect()
            ->route($route, [
                'session' => $session->session_id,
            ])
            ->with('status', $message);
    }
}
