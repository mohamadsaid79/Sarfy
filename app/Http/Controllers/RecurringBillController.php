<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\RecurringBill;
use App\Models\Wallet;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecurringBillController extends Controller
{
    public function index(Request $request): View
    {
        return view('recurring.index', [
            'bills' => RecurringBill::with(['category', 'wallet'])->orderBy('next_due_date')->get(),
            'categories' => Category::orderBy('id')->get(),
            'wallets' => Wallet::orderByDesc('is_default')->get(),
            'activeCurrencies' => $request->user()->getActiveCurrenciesList(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
            'frequency' => ['required', 'in:weekly,monthly,yearly'],
            'next_due_date' => ['required', 'date'],
            'wallet_id' => ['nullable', 'exists:wallets,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'auto_record' => ['nullable', 'boolean'],
        ]);

        RecurringBill::create([
            ...$validated,
            'currency' => strtoupper($validated['currency']),
            'auto_record' => $request->boolean('auto_record', true),
            'is_active' => true,
        ]);

        return back()->with('status', 'تم إضافة الفاتورة المتكررة بنجاح.');
    }

    public function pay(Request $request, RecurringBill $recurringBill, ExpenseService $expenseService): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'wallet_id' => ['nullable', 'exists:wallets,id'],
        ]);

        try {
            $expenseService->createExpense($request->user(), [
                'amount' => $validated['amount'] ?? $recurringBill->amount,
                'currency' => $recurringBill->currency,
                'wallet_id' => $validated['wallet_id'] ?? $recurringBill->wallet_id,
                'category_id' => $recurringBill->category_id,
                'description' => $recurringBill->title . ' (فاتورة متكررة)',
                'source' => 'recurring',
            ]);

            $recurringBill->advanceDueDate();

            return redirect()
                ->route('recurring.index')
                ->with('status', "تم تسجيل دفع الفاتورة المتكررة ({$recurringBill->title}) وتحديث الاستحقاق القادم إلى {$recurringBill->next_due_date->format('Y-m-d')}.");
        } catch (\RuntimeException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }
    }

    public function toggle(RecurringBill $recurringBill): RedirectResponse
    {
        $recurringBill->update(['is_active' => !$recurringBill->is_active]);

        return back()->with('status', 'تم تحديث حالة الفاتورة المتكررة.');
    }

    public function destroy(RecurringBill $recurringBill): RedirectResponse
    {
        $recurringBill->delete();

        return back()->with('status', 'تم حذف الفاتورة المتكررة.');
    }
}
