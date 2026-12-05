<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $now = $user->nowInTimezone();
        $fromUtc = $now->copy()->startOfMonth()->utc();
        $toUtc = $now->copy()->endOfMonth()->utc();

        $monthlySpentByCategory = Expense::whereBetween('spent_at', [$fromUtc, $toUtc])
            ->selectRaw('category_id, SUM(amount_base) as total_base')
            ->groupBy('category_id')
            ->pluck('total_base', 'category_id');

        return view('categories.index', [
            'user' => $user,
            'categories' => Category::withCount('expenses')->orderBy('id')->get(),
            'monthlySpentByCategory' => $monthlySpentByCategory,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'icon' => ['nullable', 'string', 'max:16'],
            'color' => ['nullable', 'string', 'max:16'],
            'monthly_budget' => ['nullable', 'numeric', 'min:0'],
        ]);

        Category::create([
            'name' => $validated['name'],
            'icon' => $validated['icon'] ?: '💸',
            'color' => !empty($validated['color']) ? $validated['color'] : '#6366f1',
            'monthly_budget' => !empty($validated['monthly_budget']) ? $validated['monthly_budget'] : null,
            'is_quick_reply' => true,
        ]);

        return back()->with('status', 'تم إضافة التصنيف بنجاح.');
    }

    public function updateBudget(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'monthly_budget' => ['nullable', 'numeric', 'min:0'],
        ]);

        $category->update([
            'monthly_budget' => !empty($validated['monthly_budget']) && (float) $validated['monthly_budget'] > 0
                ? $validated['monthly_budget']
                : null,
        ]);

        return back()->with('status', "تم تحديث الميزانية الشهرية لتصنيف ({$category->name}).");
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return back()->with('status', 'تم حذف التصنيف.');
    }
}
