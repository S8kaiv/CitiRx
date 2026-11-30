<?php

namespace App\Http\Controllers;

use App\Models\MicroPearl;
use App\Models\TosCompetency;
use App\Models\TosDomain;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FlashcardController extends Controller
{
    public function index(): View
    {
        return $this->browse();
    }

    public function domain(TosDomain $domain): View
    {
        return $this->browse($domain);
    }

    public function subject(Request $request, TosDomain $domain, TosCompetency $competency): View
    {
        $pearls = $competency->pearls()
            ->published()
            ->whereJsonLength('micro_pearls.recall_prompts', '>', 0)
            ->orderBy('order_index')
            ->get()
            ->filter(fn (MicroPearl $pearl): bool => $pearl->isPublished());

        return $this->review($request, $domain, $competency, $pearls);
    }

    public function show(Request $request, MicroPearl $pearl): View
    {
        abort_unless($pearl->isPublished() && $pearl->flashcards() !== [], 404);

        $pearl->loadMissing('competency.domain');

        return $this->review($request, $pearl->competency->domain, $pearl->competency, [$pearl]);
    }

    private function browse(?TosDomain $domain = null): View
    {
        $domains = TosDomain::query()->withCount('competencies')->orderBy('domain_number')->get();
        $domain ??= $domains->first();

        return view('flashcards.index', [
            'domain' => $domain,
            'domains' => $domains,
            'folders' => $domain?->competencies()->orderBy('order_index')->get() ?? collect(),
        ]);
    }

    /** @param  iterable<MicroPearl>  $pearls */
    private function review(
        Request $request,
        TosDomain $domain,
        TosCompetency $competency,
        iterable $pearls
    ): View {
        $cards = [];

        foreach ($pearls as $pearl) {
            foreach ($pearl->flashcards() as $card) {
                $cards[] = [...$card, 'pearl' => $pearl];
            }
        }

        $position = filter_var($request->query('card', '1'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        $cardCount = count($cards);
        abort_if($position === false || $position > max(1, $cardCount), 404);

        return view('flashcards.show', [
            'domain' => $domain,
            'competency' => $competency,
            'card' => $cards[$position - 1] ?? null,
            'position' => $position,
            'cardCount' => $cardCount,
        ]);
    }
}
