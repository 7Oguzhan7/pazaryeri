<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\Seller\AnswerProductQuestionRequest;
use App\Models\ProductQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class QuestionController extends Controller
{
    public function index(Request $request): Response
    {
        $seller = $request->user()->seller;

        $questions = ProductQuestion::query()
            ->where('seller_id', $seller->id)
            ->with([
                'product:id,name,slug',
                'user:id,name',
            ])
            ->orderByRaw('CASE WHEN answered_at IS NULL THEN 0 ELSE 1 END')
            ->latest('id')
            ->paginate(20)
            ->through(fn (ProductQuestion $item): array => [
                'id' => $item->id,
                'productName' => $item->product?->name,
                'productSlug' => $item->product?->slug,
                'customerName' => $item->user?->name,
                'question' => $item->question,
                'answer' => $item->answer,
                'answeredAt' => $item->answered_at?->format('d.m.Y H:i'),
                'createdAt' => $item->created_at?->format('d.m.Y H:i'),
            ]);

        return Inertia::render('Seller/Questions/Index', [
            'questions' => $questions,
        ]);
    }

    public function answer(AnswerProductQuestionRequest $request, ProductQuestion $productQuestion): RedirectResponse
    {
        Gate::authorize('answer', $productQuestion);

        $productQuestion->update([
            'answer' => trim($request->validated('answer')),
            'answered_at' => now(),
        ]);

        return back()->with('status', 'seller-question-answered');
    }
}
