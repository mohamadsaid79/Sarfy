<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\RecurringBill;
use App\Models\Wallet;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $month = $request->input('month', $user->nowInTimezone()->format('Y-m'));

        $query = Expense::with(['category', 'wallet'])->orderByDesc('spent_at');

        if ($month && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $m = Carbon::createFromFormat('Y-m', $month, $user->timezone ?: 'UTC');
            $query->whereBetween('spent_at', [$m->copy()->startOfMonth()->utc(), $m->copy()->endOfMonth()->utc()]);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('currency')) {
            $query->where('currency', strtoupper($request->input('currency')));
        }

        if ($request->filled('wallet_id')) {
            $query->where('wallet_id', $request->integer('wallet_id'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where('description', 'like', "%{$search}%");
        }

        $expenses = $query->paginate(20)->withQueryString();

        return view('expenses.index', [
            'expenses' => $expenses,
            'categories' => Category::orderBy('id')->get(),
            'wallets' => Wallet::orderByDesc('is_default')->get(),
            'activeCurrencies' => $user->getActiveCurrenciesList(),
            'selectedMonth' => $month,
            'user' => $user,
            'dueBills' => RecurringBill::where('is_active', true)->whereDate('next_due_date', '<=', now()->toDateString())->orderBy('next_due_date')->get(),
        ]);
    }

    public function store(Request $request, ExpenseService $expenseService): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'wallet_id' => ['nullable', 'exists:wallets,id'],
            'description' => ['nullable', 'string', 'max:255'],
            'manual_rate_to_base' => ['nullable', 'numeric', 'min:0.0001'],
            'spent_at' => ['nullable', 'date'],
            'receipt' => ['nullable', 'image', 'max:4096'],
        ]);

        if (!$request->boolean('force_normal')) {
            $matchedBill = RecurringBill::findMatchingForDescription($request->user(), $validated['description'] ?? null);
            if ($matchedBill) {
                return back()
                    ->withInput($request->except('receipt'))
                    ->with('recurring_match', [
                        'bill_id' => $matchedBill->id,
                        'title' => $matchedBill->title,
                        'amount' => $matchedBill->amount,
                        'currency' => $matchedBill->currency,
                        'next_due_date' => $matchedBill->next_due_date->format('Y-m-d'),
                    ]);
            }
        }

        if ($request->hasFile('receipt')) {
            $validated['receipt_path'] = $request->file('receipt')->store('receipts', 'public');
        }

        try {
            $expenseService->createExpense($request->user(), $validated);
            return back()->with('status', 'تم تسجيل المصروف وخصمه من المحفظة بنجاح.');
        } catch (\RuntimeException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput($request->except('receipt'));
        }
    }

    public function edit(Request $request, Expense $expense): View
    {
        $user = $request->user();

        return view('expenses.edit', [
            'expense' => $expense,
            'categories' => Category::orderBy('id')->get(),
            'wallets' => Wallet::orderByDesc('is_default')->get(),
            'activeCurrencies' => $user->getActiveCurrenciesList(),
            'user' => $user,
        ]);
    }

    public function update(Request $request, Expense $expense, ExpenseService $expenseService): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'wallet_id' => ['nullable', 'exists:wallets,id'],
            'description' => ['nullable', 'string', 'max:255'],
            'manual_rate_to_base' => ['nullable', 'numeric', 'min:0.0001'],
            'spent_at' => ['nullable', 'date'],
            'receipt' => ['nullable', 'image', 'max:4096'],
        ]);

        if ($request->hasFile('receipt')) {
            $validated['receipt_path'] = $request->file('receipt')->store('receipts', 'public');
        }

        $expenseService->updateExpense($expense, $validated);

        return redirect()->route('expenses.index')->with('status', 'تم تعديل المصروف وتحديث رصيد المحفظة بنجاح.');
    }

    public function destroy(Expense $expense, ExpenseService $expenseService): RedirectResponse
    {
        $expenseService->deleteExpense($expense);

        return back()->with('status', 'تم حذف المصروف واسترداد قيمته للمحفظة.');
    }
}
