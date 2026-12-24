<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FaqTopic;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Faq;
use App\Services\ShopAnswers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(ShopAnswers $answers): View
    {
        return view('admin.faqs.index', [
            'faqs' => Faq::query()->orderBy('sort')->orderBy('id')->get(),
            'automatic' => $answers->all(),
        ]);
    }

    public function create(): View
    {
        return view('admin.faqs.form', ['faq' => new Faq(['topic' => FaqTopic::Ordering, 'sort' => 0, 'is_published' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Faq);
    }

    public function edit(Faq $faq): View
    {
        return view('admin.faqs.form', compact('faq'));
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        return $this->save($request, $faq);
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();
        ActivityLog::record('faq.delete', $faq->question);

        return back()->with('success', 'Question deleted.');
    }

    private function save(Request $request, Faq $faq): RedirectResponse
    {
        $faq->fill($request->validate([
            'topic' => ['required', Rule::enum(FaqTopic::class)],
            'question' => ['required', 'string', 'max:200'],
            'answer' => ['required', 'string', 'max:2000'],
            'is_published' => ['required', 'boolean'],
            'sort' => ['required', 'integer', 'between:0,9999'],
        ]))->save();
        ActivityLog::record('faq.save', $faq->question);

        return redirect()->route('admin.faqs.index')->with('success', 'Question saved.');
    }
}
