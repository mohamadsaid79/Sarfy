<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Debt;
use App\Models\Expense;
use App\Models\FamilyTransfer;
use App\Models\RecurringBill;
use App\Models\Scopes\UserScope;
use App\Models\TelegramLoginToken;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class TelegramBotHandler
{
    public function __construct(
        protected TelegramService $telegram,
        protected ExpenseService $expenseService,
        protected ExchangeRateService $exchangeRateService,
        protected CsvExportService $csvExportService,
        protected WalletService $walletService
    ) {}

    public function handle(array $update): void
    {
        if (isset($update['callback_query'])) {
            $this->handleCallbackQuery($update['callback_query']);
            return;
        }

        $message = $update['message'] ?? null;
        if (!$message || empty($message['chat']['id'])) {
            return;
        }

        $chatId = (string) $message['chat']['id'];
        $rawText = trim((string) ($message['text'] ?? ''));
        $username = $message['from']['username'] ?? null;
        $photos = $message['photo'] ?? null;

        if ($photos && is_array($photos)) {
            $user = User::where('telegram_chat_id', $chatId)->first();
            if (!$user) {
                $this->telegram->sendMessage(
                    $chatId,
                    "⚠️ حسابك غير مربوط بعد.\nافتح لوحة تحكم *صرفي* واضغط على *ربط بوت تلجرام* للحصول على رابط التفعيل."
                );
                return;
            }

            $this->handlePhotoMessage($user, $chatId, $photos, trim((string) ($message['caption'] ?? '')));
            return;
        }

        if ($rawText === '') {
            return;
        }

        $text = $this->normalizeDigits($rawText);

        // Handle /start <TOKEN> deep linking
        if (str_starts_with($text, '/start')) {
            $parts = preg_split('/\s+/', $text, 2);
            $token = $parts[1] ?? null;
            $this->handleStart($chatId, $username, $token);
            return;
        }

        $user = User::where('telegram_chat_id', $chatId)->first();
        if (!$user) {
            $this->telegram->sendMessage(
                $chatId,
                "⚠️ حسابك غير مربوط بعد.\nافتح لوحة تحكم *صرفي* واضغط على *ربط بوت تلجرام* للحصول على رابط التفعيل."
            );
            return;
        }

        if ($this->handleCommandsAndIntents($user, $chatId, $text)) {
            return;
        }

        // Multi-line expense support
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R+/u', $text))));
        if (count($lines) > 1) {
            $this->handleMultiLineInput($user, $chatId, $lines);
            return;
        }

        if ($this->tryHandleDeposit($user, $chatId, $text)) {
            return;
        }

        if ($this->tryHandleFamilyTransfer($user, $chatId, $text)) {
            return;
        }

        if ($this->tryHandleDebt($user, $chatId, $text)) {
            return;
        }

        $this->handleExpenseInput($user, $chatId, $text);
    }

    protected function handleCommandsAndIntents(User $user, string $chatId, string $text): bool
    {
        $lower = mb_strtolower(trim($text));

        if (str_starts_with($lower, '/login') || in_array($lower, ['دخول', 'رابط الدخول', 'تسجيل الدخول'], true)) {
            $this->handleLogin($user, $chatId);
            return true;
        }

        if (str_starts_with($lower, '/summary') || $this->matchesAnyPhrase($lower, ['ملخص', 'مصاريف الشهر', 'صرفت كام', 'صرفت كم', 'تقرير الشهر'])) {
            $this->handleSummary($user, $chatId);
            return true;
        }

        if (str_starts_with($lower, '/rates') || $this->matchesAnyPhrase($lower, ['اسعار الصرف', 'أسعار الصرف', 'سعر الصرف', 'سعر الدولار', 'الدولار بكام'])) {
            $this->handleRates($user, $chatId);
            return true;
        }

        if (str_starts_with($lower, '/balance') || $this->matchesAnyPhrase($lower, ['رصيد', 'رصيدي', 'كم رصيدي', 'المحافظ', 'فلوسي'])) {
            $this->handleBalance($user, $chatId);
            return true;
        }

        if (str_starts_with($lower, '/debts') || $this->matchesAnyPhrase($lower, ['الديون', 'ديوني', 'عليا كام', 'ليا كام', 'لي عند', 'علي ل'])) {
            $this->handleDebts($user, $chatId);
            return true;
        }

        if (str_starts_with($lower, '/family') || in_array($lower, ['حوالات الاهل', 'حوالات الأهل', 'فلوس الاهل', 'فلوس الأهل'], true)) {
            $this->handleFamilySummary($user, $chatId);
            return true;
        }

        if (str_starts_with($lower, '/recurring') || $this->matchesAnyPhrase($lower, ['الفواتير', 'الفواتير المتكررة', 'المتكررة'])) {
            $this->handleRecurring($user, $chatId);
            return true;
        }

        if (str_starts_with($lower, '/undo') || in_array($lower, ['تراجع', 'الغاء', 'إلغاء', 'احذف اخر مصروف'], true)) {
            $this->handleUndoLast($user, $chatId);
            return true;
        }

        if (str_starts_with($lower, '/export')) {
            $this->handleExport($user, $chatId);
            return true;
        }

        if (str_starts_with($lower, '/help') || in_array($lower, ['مساعدة', 'مساعده', 'الأوامر', 'اوامر'], true)) {
            $this->sendHelp($chatId, $user);
            return true;
        }

        return false;
    }

    protected function handleStart(string $chatId, ?string $username, ?string $token): void
    {
        if ($token) {
            $user = User::where('telegram_link_token', $token)
                ->where('telegram_link_expires_at', '>', now())
                ->first();

            if ($user) {
                $user->forceFill([
                    'telegram_chat_id' => $chatId,
                    'telegram_username' => $username,
                    'telegram_link_token' => null,
                    'telegram_link_expires_at' => null,
                ])->save();

                $this->telegram->sendMessage(
                    $chatId,
                    "✅ أهلاً بك يا *{$user->name}* في *صرفي (Sarfy)*!\n"
                    . "تم ربط حسابك بنجاح. عملتك الأساسية: *{$user->base_currency}*.\n\n"
                    . "📝 *للتسجيل السريع:*\n"
                    . "• مصروف: `250 try غدا` أو `صرفت 150 على القهوة`\n"
                    . "• إيداع: `اودعت 500 دولار` أو `استلمت 3000 من دولار`\n"
                    . "• دين: `سلفت أحمد 500` أو `استلفت من علي 300`\n"
                    . "• أو أرسل الرقم فقط مثل `250` لاختيار العملة والتصنيف بالأزرار.",
                    ['reply_markup' => json_encode($this->quickReplyKeyboard($user))]
                );
                return;
            }

            $this->telegram->sendMessage($chatId, "❌ رابط الربط غير صالح أو منتهي الصلاحية. يرجى إنشاء رابط جديد من لوحة التحكم.");
            return;
        }

        $existing = User::where('telegram_chat_id', $chatId)->first();
        if ($existing) {
            $this->sendHelp($chatId, $existing);
        } else {
            $this->telegram->sendMessage(
                $chatId,
                "👋 مرحباً بك في *صرفي (Sarfy)*!\nلربط حسابك، سجل الدخول في لوحة التحكم واضغط على زر *ربط تلجرام*."
            );
        }
    }

    protected function handleLogin(User $user, string $chatId): void
    {
        $token = Str::random(48);
        TelegramLoginToken::create([
            'user_id' => $user->id,
            'token' => $token,
            'expires_at' => now()->addMinutes(5),
        ]);

        $url = route('telegram.magic-login', ['token' => $token]);

        $this->telegram->sendMessage(
            $chatId,
            "🔐 *رابط الدخول المباشر (Magic Link)*\n"
            . "صالح لمدة 5 دقائق ولمرة واحدة فقط:\n"
            . $url
        );
    }

    protected function handleSummary(User $user, string $chatId): void
    {
        $now = $user->nowInTimezone();
        $fromUtc = $now->copy()->startOfMonth()->utc();
        $toUtc = $now->copy()->endOfMonth()->utc();

        $expenses = Expense::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->whereBetween('spent_at', [$fromUtc, $toUtc])
            ->get();

        if ($expenses->isEmpty()) {
            $this->telegram->sendMessage($chatId, "📊 لا توجد مصاريف مسجلة لهذا الشهر حتى الآن.");
            return;
        }

        $byCurrency = $expenses->groupBy('currency')->map(fn ($group) => $group->sum('amount'));
        $totalBase = $expenses->sum('amount_base');

        $lines = ["📊 *ملخص مصاريف شهر {$now->format('Y-m')}*\n"];
        foreach ($byCurrency as $cur => $sum) {
            $lines[] = "• {$cur}: *" . number_format((float) $sum, 2) . "*";
        }
        $lines[] = "\n💰 *الإجمالي الموحد:* " . number_format((float) $totalBase, 2) . " *{$user->base_currency}*";

        if ($user->monthly_budget && (float) $user->monthly_budget > 0) {
            $pct = round(($totalBase / (float) $user->monthly_budget) * 100, 1);
            $lines[] = "🎯 *نسبة استهلاك الميزانية:* {$pct}% من " . number_format((float) $user->monthly_budget, 2) . " {$user->base_currency}";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines));
    }

    protected function handleRates(User $user, string $chatId): void
    {
        $base = strtoupper($user->base_currency ?: 'TRY');
        $currencies = $user->getActiveCurrenciesList();

        $lines = ["💱 *أسعار الصرف الحالية مقابل {$base}*\n"];
        foreach ($currencies as $cur) {
            if ($cur === $base) {
                continue;
            }
            $fx = $this->exchangeRateService->convert(1, $cur, $base);
            $lines[] = "• 1 *{$cur}* = " . number_format($fx['exchange_rate_to_base'], 4) . " {$base}";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines));
    }

    protected function handleBalance(User $user, string $chatId): void
    {
        $wallets = Wallet::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->get();

        if ($wallets->isEmpty()) {
            $this->telegram->sendMessage($chatId, "👛 لا توجد محافظ مسجلة بعد.");
            return;
        }

        $lines = ["👛 *أرصدة المحافظ الحالية*\n"];
        foreach ($wallets as $wallet) {
            $star = $wallet->is_default ? ' ⭐' : '';
            $lines[] = "• {$wallet->name}{$star}: *" . number_format((float) $wallet->balance, 2) . " {$wallet->currency}*";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines));
    }

    protected function handleDebts(User $user, string $chatId): void
    {
        $debts = Debt::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->whereIn('status', ['open', 'partial'])
            ->orderByDesc('occurred_at')
            ->get();

        if ($debts->isEmpty()) {
            $this->telegram->sendMessage($chatId, "🤝 لا توجد ديون مفتوحة حالياً.");
            return;
        }

        $lentLines = [];
        $borrowedLines = [];

        foreach ($debts as $d) {
            $rem = number_format($d->remainingAmount(), 2);
            $line = "• {$d->person_name}: *{$rem} {$d->currency}*";
            if ($d->type === 'lent') {
                $lentLines[] = $line;
            } else {
                $borrowedLines[] = $line;
            }
        }

        $msg = ["🤝 *ملخص الديون المفتوحة*\n"];
        if (!empty($lentLines)) {
            $msg[] = "🟢 *ديون لك (عطيت):*";
            $msg = array_merge($msg, $lentLines, ['']);
        }
        if (!empty($borrowedLines)) {
            $msg[] = "🔴 *ديون عليك (أخذت):*";
            $msg = array_merge($msg, $borrowedLines);
        }

        $this->telegram->sendMessage($chatId, implode("\n", $msg));
    }

    protected function handleRecurring(User $user, string $chatId): void
    {
        $bills = RecurringBill::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('next_due_date')
            ->get();

        if ($bills->isEmpty()) {
            $this->telegram->sendMessage($chatId, "🔁 لا توجد فواتير متكررة نشطة حالياً.");
            return;
        }

        $lines = ["🔁 *الفواتير المتكررة النشطة*\n"];
        $buttons = [];
        foreach ($bills as $bill) {
            $dueFlag = $bill->next_due_date->lte(now()->startOfDay()) ? ' ⚠️ مستحقة' : '';
            $lines[] = "• *{$bill->title}*: " . number_format((float) $bill->amount, 2) . " {$bill->currency} (الاستحقاق: {$bill->next_due_date->format('Y-m-d')}){$dueFlag}";
            $buttons[] = ['text' => "✓ دفع {$bill->title}", 'callback_data' => "tg_rec_pay:{$bill->id}"];
        }

        $this->telegram->sendMessage(
            $chatId,
            implode("\n", $lines),
            ['reply_markup' => json_encode(['inline_keyboard' => array_chunk($buttons, 2)])]
        );
    }

    protected function handleUndoLast(User $user, string $chatId): void
    {
        $last = Expense::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        if (!$last) {
            $this->telegram->sendMessage($chatId, "⚠️ لا يوجد مصروف للتراجع عنه.");
            return;
        }

        $desc = $last->description ?: 'مصروف';
        $amt = number_format((float) $last->amount, 2) . ' ' . $last->currency;
        $this->expenseService->deleteExpense($last);

        $this->telegram->sendMessage($chatId, "🗑 تم التراجع وحذف آخر مصروف (*{$desc}* — {$amt}) واسترداد المبلغ للمحفظة.");
    }

    protected function handleExport(User $user, string $chatId): void
    {
        $now = $user->nowInTimezone();
        $csv = $this->csvExportService->generateCsvString(
            $user,
            $now->copy()->startOfMonth()->utc(),
            $now->copy()->endOfMonth()->utc()
        );

        $filename = "sarfy-{$now->format('Y-m')}.csv";
        $this->telegram->sendDocument($chatId, $filename, $csv, "📄 تقرير مصاريف شهر {$now->format('Y-m')}");
    }

    protected function handleFamilySummary(User $user, string $chatId): void
    {
        $transfers = FamilyTransfer::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->orderByDesc('month_key')
            ->get();

        if ($transfers->isEmpty()) {
            $this->telegram->sendMessage($chatId, "👪 لا توجد حوالات من الأهل مسجلة بعد.\nيمكنك إرسال: `حوالة اهل من الوالد 500 دولار`");
            return;
        }

        $byCurrency = $transfers->groupBy('currency')->map(fn ($g) => $g->sum('amount'));
        $totalBase = $transfers->sum('amount_base');

        $lines = ["👪 *ملخص حوالات الأهل (كل الشهور)*\n"];
        foreach ($byCurrency as $cur => $sum) {
            $lines[] = "• {$cur}: *" . number_format((float) $sum, 2) . "*";
        }
        $lines[] = "\n💰 *الإجمالي بـ {$user->base_currency}:* " . number_format((float) $totalBase, 2);

        $this->telegram->sendMessage($chatId, implode("\n", $lines));
    }

    protected function handlePhotoMessage(User $user, string $chatId, array $photos, string $rawCaption): void
    {
        $largest = end($photos);
        $fileId = $largest['file_id'] ?? null;
        if (!$fileId) {
            return;
        }

        $caption = $this->normalizeDigits($rawCaption);
        if ($caption !== '' && $this->tryHandleFamilyTransfer($user, $chatId, $caption, $fileId)) {
            return;
        }

        $lastTransferId = Cache::get("tg_last_family_transfer:{$chatId}");
        if ($lastTransferId) {
            $transfer = FamilyTransfer::withoutGlobalScope(UserScope::class)
                ->where('user_id', $user->id)
                ->find($lastTransferId);

            if ($transfer) {
                $path = $this->telegram->downloadFileToPublicStorage($fileId, 'family-proofs');
                if ($path) {
                    $transfer->update(['proof_image_path' => $path]);
                    Cache::forget("tg_last_family_transfer:{$chatId}");
                    $this->telegram->sendMessage(
                        $chatId,
                        "📸 *تم إرفاق صورة إثبات التحويل بنجاح* لحوالة *{$transfer->sender_name}* (" . number_format((float) $transfer->amount, 2) . " {$transfer->currency})."
                    );
                    return;
                }
            }
        }

        $this->telegram->sendMessage(
            $chatId,
            "📸 لإرفاق صورة إثبات التحويل لحوالات الأهل:\n"
            . "• أرسل رسالة الحوالة أولاً مثل: `حوالة اهل من الوالد 500 دولار`\n"
            . "• ثم أرسل الصورة مباشرة، أو أرسل الصورة مع كتابة تفاصيل الحوالة في التعليق."
        );
    }

    protected function tryHandleFamilyTransfer(User $user, string $chatId, string $text, ?string $photoFileId = null): bool
    {
        if (!$this->matchesAnyPhrase($text, ['حوالة اهل', 'حواله اهل', 'حوالة الأهل', 'حواله الأهل', 'من اهلي', 'من أهلي', 'اهلي بعتولي', 'أهلي بعتولي', 'حوالة من', 'حواله من'])) {
            return false;
        }

        if (!preg_match('/(\d+(?:[.,]\d+)?)/u', $text, $numMatch)) {
            return false;
        }

        $amount = (float) str_replace(',', '.', $numMatch[1]);
        if ($amount <= 0) {
            return false;
        }

        // Optional manual exchange rate: e.g. "بسعر 34.5" or "سعر 34.5"
        $manualRate = null;
        if (preg_match('/(?:بسعر|سعر)\s*(\d+(?:[.,]\d+)?)/u', $text, $rateMatch)) {
            $manualRate = (float) str_replace(',', '.', $rateMatch[1]);
            $textWithoutRate = str_replace($rateMatch[0], '', $text);
        } else {
            $textWithoutRate = $text;
        }

        $baseCurrency = strtoupper($user->base_currency ?: 'TRY');
        [$currency, $cleaned] = $this->extractCurrency($textWithoutRate, $baseCurrency);

        $sender = preg_replace('/\d+(?:[.,]\d+)?/u', '', $cleaned, 1);
        $sender = preg_replace('/\b(حوالة|حواله|اهل|الأهل|اهلي|أهلي|بعتولي|من|لي|ل|في)\b/ui', '', (string) $sender);
        $sender = trim(preg_replace('/\s+/u', ' ', (string) $sender));
        if ($sender === '') {
            $sender = 'الأهل';
        }

        $fx = $this->exchangeRateService->convert($amount, $currency, $baseCurrency, $manualRate);
        $now = $user->nowInTimezone();

        $proofPath = $photoFileId
            ? $this->telegram->downloadFileToPublicStorage($photoFileId, 'family-proofs')
            : null;

        $transfer = FamilyTransfer::create([
            'user_id' => $user->id,
            'sender_name' => mb_substr($sender, 0, 100),
            'amount' => $amount,
            'currency' => $currency,
            'exchange_rate_to_base' => $fx['exchange_rate_to_base'],
            'amount_base' => $fx['amount_base'],
            'exchange_rate_to_usd' => $fx['exchange_rate_to_usd'],
            'amount_usd' => $fx['amount_usd'],
            'month_key' => $now->format('Y-m'),
            'received_at' => $now->toDateString(),
            'deposit_to_wallet' => false,
            'notes' => 'مسجلة عبر تلجرام',
            'proof_image_path' => $proofPath,
        ]);

        Cache::put("tg_last_family_transfer:{$chatId}", $transfer->id, now()->addMinutes(15));

        $photoNote = $proofPath
            ? "\n📸 *تم إرفاق صورة إثبات التحويل*"
            : "\n📸 يمكنك إرسال صورة إثبات التحويل الآن لإرفاقها بهذه الحوالة.";

        $this->telegram->sendMessage(
            $chatId,
            "👪 *تم تسجيل حوالة الأهل بنجاح*\n"
            . "• المرسل: *{$transfer->sender_name}*\n"
            . "• المبلغ: *" . number_format($amount, 2) . " {$currency}*\n"
            . "• سعر الصرف المسجل: *" . number_format((float) $transfer->exchange_rate_to_base, 4) . "*\n"
            . "• المعادل: *" . number_format((float) $transfer->amount_base, 2) . " {$baseCurrency}*"
            . $photoNote
        );

        return true;
    }

    protected function tryHandleDeposit(User $user, string $chatId, string $text): bool
    {
        if (!$this->matchesAnyPhrase($text, ['ايداع', 'إيداع', 'أودعت', 'اودعت', 'استلمت', 'جالي', 'راتب', 'اضافة رصيد', 'deposit'])) {
            return false;
        }

        if (!preg_match('/(\d+(?:[.,]\d+)?)/u', $text, $numMatch)) {
            return false;
        }

        $amount = (float) str_replace(',', '.', $numMatch[1]);
        if ($amount <= 0) {
            return false;
        }

        $isUsdSource = $this->matchesAnyPhrase($text, ['من دولار', 'من الدولار', 'حوالة دولار', 'فك دولار', 'from usd']);
        [$currency, $cleaned] = $this->extractCurrency($text, strtoupper($user->base_currency ?: 'TRY'));

        $wallet = Wallet::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->where('currency', $currency)
            ->first()
            ?? Wallet::withoutGlobalScope(UserScope::class)
                ->where('user_id', $user->id)
                ->where('is_default', true)
                ->first();

        if (!$wallet) {
            $this->telegram->sendMessage($chatId, "⚠️ لا توجد محفظة مسجلة لإيداع الرصيد.");
            return true;
        }

        $desc = trim(preg_replace('/\b(ايداع|إيداع|أودعت|اودعت|استلمت|جالي|اضافة|رصيد|deposit)\b/ui', '', $cleaned));
        $desc = trim(preg_replace('/\d+(?:[.,]\d+)?/u', '', $desc)) ?: 'إيداع عبر تلجرام';

        $tx = $this->walletService->deposit($wallet, $amount, $desc, null, $isUsdSource);

        $usdNote = $tx->is_usd_source ? "\n💵 *مسجل كمستلم من الدولار*" : '';
        $this->telegram->sendMessage(
            $chatId,
            "💰 *تم تسجيل الإيداع بنجاح*\n"
            . "• المحفظة: *{$wallet->name}*\n"
            . "• المبلغ المضاف: *+" . number_format($amount, 2) . " {$wallet->currency}*\n"
            . "• الرصيد الحالي: *" . number_format((float) $tx->balance_after, 2) . " {$wallet->currency}*"
            . $usdNote
        );

        return true;
    }

    protected function tryHandleDebt(User $user, string $chatId, string $text): bool
    {
        $isLent = $this->matchesAnyPhrase($text, ['سلفت', 'عطيت', 'أعطيت', 'اقرضت', 'أقرضت', 'لي عند']);
        $isBorrowed = $this->matchesAnyPhrase($text, ['استلفت', 'أخذت', 'اخدت', 'دين علي', 'علي ل']);

        if (!$isLent && !$isBorrowed) {
            return false;
        }

        if (!preg_match('/(\d+(?:[.,]\d+)?)/u', $text, $numMatch)) {
            return false;
        }

        $amount = (float) str_replace(',', '.', $numMatch[1]);
        if ($amount <= 0) {
            return false;
        }

        [$currency, $cleaned] = $this->extractCurrency($text, strtoupper($user->base_currency ?: 'TRY'));
        $person = preg_replace('/\d+(?:[.,]\d+)?/u', '', $cleaned);
        $person = preg_replace('/\b(سلفت|عطيت|أعطيت|اقرضت|أقرضت|استلفت|أخذت|اخدت|لي|عند|علي|من|ل|الى|إلى|دين)\b/ui', '', (string) $person);
        $person = trim(preg_replace('/\s+/u', ' ', (string) $person));

        if ($person === '') {
            $person = 'شخص غير محدد';
        }

        $debt = Debt::create([
            'user_id' => $user->id,
            'type' => $isLent ? 'lent' : 'borrowed',
            'person_name' => mb_substr($person, 0, 100),
            'amount' => $amount,
            'paid_amount' => 0,
            'currency' => $currency,
            'occurred_at' => now()->toDateString(),
            'status' => 'open',
            'notes' => 'مسجل عبر تلجرام',
        ]);

        $typeLabel = $debt->isLent() ? '🟢 دين لك (عطيت)' : '🔴 دين عليك (أخذت)';
        $this->telegram->sendMessage(
            $chatId,
            "🤝 *تم تسجيل الدين بنجاح*\n"
            . "• النوع: {$typeLabel}\n"
            . "• الشخص: *{$debt->person_name}*\n"
            . "• المبلغ: *" . number_format((float) $debt->amount, 2) . " {$debt->currency}*"
        );

        return true;
    }

    protected function handleMultiLineInput(User $user, string $chatId, array $lines): void
    {
        $recorded = [];
        $failed = 0;

        foreach ($lines as $line) {
            $parsed = $this->parseExpenseLine($user, $line);
            if (!$parsed) {
                $failed++;
                continue;
            }

            try {
                $category = $this->matchCategory($user, $parsed['description']);
                $expense = $this->expenseService->createExpense($user, [
                    'amount' => $parsed['amount'],
                    'currency' => $parsed['currency'],
                    'category_id' => $category?->id,
                    'description' => $parsed['description'] ?: ($category?->name ?? 'مصروف سريع'),
                    'source' => 'telegram',
                ]);
                $recorded[] = $expense;
            } catch (\Throwable $e) {
                $failed++;
            }
        }

        if (empty($recorded)) {
            $this->sendHelp($chatId, $user);
            return;
        }

        $totalBase = collect($recorded)->sum('amount_base');
        $msg = ["✅ *تم تسجيل " . count($recorded) . " مصاريف دفعة واحدة:*\n"];
        foreach ($recorded as $e) {
            $msg[] = "• {$e->description}: *" . number_format((float) $e->amount, 2) . " {$e->currency}*";
        }
        $msg[] = "\n💰 *الإجمالي:* " . number_format((float) $totalBase, 2) . " *{$user->base_currency}*";
        if ($failed > 0) {
            $msg[] = "⚠️ لم يتم التعرف على {$failed} سطور.";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $msg));
    }

    protected function handleExpenseInput(User $user, string $chatId, string $text): void
    {
        // Case 1: Number only -> interactive inline buttons
        if (preg_match('/^\s*(\d+(?:[.,]\d+)?)\s*$/u', $text, $m)) {
            $amount = (float) str_replace(',', '.', $m[1]);
            if ($amount <= 0) {
                return;
            }

            Cache::put("tg_draft:{$chatId}", ['amount' => $amount], now()->addMinutes(10));

            $buttons = [];
            foreach ($user->getActiveCurrenciesList() as $cur) {
                $buttons[] = ['text' => $cur, 'callback_data' => "tg_cur:{$cur}"];
            }

            $this->telegram->sendMessage(
                $chatId,
                "💵 المبلغ: *" . number_format($amount, 2) . "*\nاختر العملة:",
                ['reply_markup' => json_encode(['inline_keyboard' => array_chunk($buttons, 3)])]
            );
            return;
        }

        // Case 2: Smart flexible text parsing (e.g. "250 try غدا", "صرفت 150 على القهوة", "غدا 200 ليرة")
        $parsed = $this->parseExpenseLine($user, $text);
        if ($parsed) {
            $category = $this->matchCategory($user, $parsed['description']);

            try {
                $expense = $this->expenseService->createExpense($user, [
                    'amount' => $parsed['amount'],
                    'currency' => $parsed['currency'],
                    'category_id' => $category?->id,
                    'description' => $parsed['description'] ?: ($category?->name ?? 'مصروف سريع'),
                    'source' => 'telegram',
                ]);

                $matchedBill = RecurringBill::findMatchingForDescription($user, $expense->description);
                $this->sendExpenseConfirmation($chatId, $expense, $matchedBill);
            } catch (\Throwable $e) {
                $this->telegram->sendMessage($chatId, "⚠️ " . $e->getMessage());
            }
            return;
        }

        $this->sendHelp($chatId, $user);
    }

    protected function parseExpenseLine(User $user, string $text): ?array
    {
        $baseCurrency = strtoupper($user->base_currency ?: 'TRY');

        // Preserve exact format: "250 try غدا"
        if (preg_match('/^\s*(\d+(?:[.,]\d+)?)\s+([a-zA-Z]{3})(?:\s+(.+))?$/u', $text, $m)) {
            $amount = (float) str_replace(',', '.', $m[1]);
            if ($amount <= 0) {
                return null;
            }
            return [
                'amount' => $amount,
                'currency' => strtoupper($m[2]),
                'description' => trim((string) ($m[3] ?? '')),
            ];
        }

        if (!preg_match('/(\d+(?:[.,]\d+)?)/u', $text, $numMatch)) {
            return null;
        }

        $amount = (float) str_replace(',', '.', $numMatch[1]);
        if ($amount <= 0) {
            return null;
        }

        [$currency, $withoutCurrency] = $this->extractCurrency($text, $baseCurrency);
        $desc = preg_replace('/\d+(?:[.,]\d+)?/u', '', $withoutCurrency, 1);
        $desc = preg_replace('/\b(صرفت|دفعت|اشتريت|شريت|على|في|من|ب|عن)\b/ui', '', (string) $desc);
        $desc = trim(preg_replace('/\s+/u', ' ', (string) $desc));

        return [
            'amount' => $amount,
            'currency' => $currency,
            'description' => $desc,
        ];
    }

    protected function handleCallbackQuery(array $callback): void
    {
        $callbackId = (string) ($callback['id'] ?? '');
        $chatId = (string) ($callback['message']['chat']['id'] ?? '');
        $messageId = (int) ($callback['message']['message_id'] ?? 0);
        $data = (string) ($callback['data'] ?? '');

        $this->telegram->answerCallbackQuery($callbackId);

        $user = User::where('telegram_chat_id', $chatId)->first();
        if (!$user) {
            return;
        }

        if (str_starts_with($data, 'tg_undo:')) {
            $expenseId = (int) substr($data, 8);
            $expense = Expense::withoutGlobalScope(UserScope::class)
                ->where('user_id', $user->id)
                ->find($expenseId);

            if ($expense) {
                $desc = $expense->description ?: 'مصروف';
                $this->expenseService->deleteExpense($expense);
                $this->telegram->editMessageText($chatId, $messageId, "🗑 تم التراجع وحذف المصروف (*{$desc}*) واسترداد المبلغ للمحفظة.");
            } else {
                $this->telegram->editMessageText($chatId, $messageId, "⚠️ المصروف محذوف بالفعل.");
            }
            return;
        }

        if (str_starts_with($data, 'tg_rec_adv:')) {
            $billId = (int) substr($data, 11);
            $bill = RecurringBill::withoutGlobalScope(UserScope::class)
                ->where('user_id', $user->id)
                ->find($billId);

            if ($bill) {
                $bill->advanceDueDate();
                $this->telegram->sendMessage($chatId, "🔁 تم تحديث موعد الاستحقاق القادم لفاتورة *{$bill->title}* إلى `{$bill->next_due_date->format('Y-m-d')}`.");
            }
            return;
        }

        if (str_starts_with($data, 'tg_rec_pay:')) {
            $billId = (int) substr($data, 11);
            $bill = RecurringBill::withoutGlobalScope(UserScope::class)
                ->where('user_id', $user->id)
                ->find($billId);

            if ($bill) {
                try {
                    $this->expenseService->createExpense($user, [
                        'amount' => $bill->amount,
                        'currency' => $bill->currency,
                        'wallet_id' => $bill->wallet_id,
                        'category_id' => $bill->category_id,
                        'description' => $bill->title . ' (فاتورة متكررة)',
                        'source' => 'recurring',
                    ]);
                    $bill->advanceDueDate();
                    $this->telegram->sendMessage($chatId, "✅ تم دفع الفاتورة المتكررة *{$bill->title}* (" . number_format((float) $bill->amount, 2) . " {$bill->currency}) وتحديث الاستحقاق إلى `{$bill->next_due_date->format('Y-m-d')}`.");
                } catch (\Throwable $e) {
                    $this->telegram->sendMessage($chatId, "⚠️ " . $e->getMessage());
                }
            }
            return;
        }

        $draft = Cache::get("tg_draft:{$chatId}");
        if (!$draft || empty($draft['amount'])) {
            $this->telegram->editMessageText($chatId, $messageId, "⏱️ انتهت الجلسة، أرسل المبلغ مرة أخرى.");
            return;
        }

        if (str_starts_with($data, 'tg_cur:')) {
            $currency = substr($data, 7);
            $draft['currency'] = strtoupper($currency);
            Cache::put("tg_draft:{$chatId}", $draft, now()->addMinutes(10));

            $categories = Category::withoutGlobalScope(UserScope::class)
                ->where('user_id', $user->id)
                ->get();

            $buttons = [];
            foreach ($categories as $cat) {
                $buttons[] = [
                    'text' => "{$cat->icon} {$cat->name}",
                    'callback_data' => "tg_cat:{$cat->id}",
                ];
            }

            $this->telegram->editMessageText(
                $chatId,
                $messageId,
                "💵 المبلغ: *" . number_format((float) $draft['amount'], 2) . " {$draft['currency']}*\nاختر التصنيف:",
                ['reply_markup' => json_encode(['inline_keyboard' => array_chunk($buttons, 2)])]
            );
            return;
        }

        if (str_starts_with($data, 'tg_cat:')) {
            $catId = (int) substr($data, 7);
            $category = Category::withoutGlobalScope(UserScope::class)
                ->where('user_id', $user->id)
                ->find($catId);

            Cache::forget("tg_draft:{$chatId}");

            try {
                $expense = $this->expenseService->createExpense($user, [
                    'amount' => $draft['amount'],
                    'currency' => $draft['currency'] ?? $user->base_currency,
                    'category_id' => $category?->id,
                    'description' => $category?->name ?? 'مصروف',
                    'source' => 'telegram',
                ]);

                $walletText = $expense->wallet
                    ? "\n👛 رصيد {$expense->wallet->name}: *" . number_format((float) $expense->wallet->balance, 2) . " {$expense->wallet->currency}*"
                    : '';

                $this->telegram->editMessageText(
                    $chatId,
                    $messageId,
                    "✅ *تم تسجيل المصروف بنجاح*\n"
                    . "• المبلغ: *" . number_format((float) $expense->amount, 2) . " {$expense->currency}*\n"
                    . "• المعادل: *" . number_format((float) $expense->amount_base, 2) . " {$expense->base_currency}*\n"
                    . "• التصنيف: " . ($category ? "{$category->icon} {$category->name}" : 'أخرى')
                    . $walletText
                );
            } catch (\Throwable $e) {
                $this->telegram->editMessageText($chatId, $messageId, "⚠️ " . $e->getMessage());
            }
        }
    }

    protected function sendExpenseConfirmation(string $chatId, Expense $expense, ?RecurringBill $matchedBill = null): void
    {
        $expense->loadMissing(['category', 'wallet']);
        $catLabel = $expense->category ? "{$expense->category->icon} {$expense->category->name}" : 'أخرى';
        $walletLine = $expense->wallet
            ? "\n👛 رصيد {$expense->wallet->name}: *" . number_format((float) $expense->wallet->balance, 2) . " {$expense->wallet->currency}*"
            : '';

        $recurringLine = $matchedBill
            ? "\n\n🔁 *ملاحظة:* هذه تطابق فاتورة متكررة مجدولة (*{$matchedBill->title}*)."
            : '';

        $keyboard = [
            [['text' => '🗑 تراجع عن هذا المصروف', 'callback_data' => "tg_undo:{$expense->id}"]],
        ];
        if ($matchedBill) {
            $keyboard[] = [['text' => "🔁 تحديث استحقاق: {$matchedBill->title}", 'callback_data' => "tg_rec_adv:{$matchedBill->id}"]];
        }

        $this->telegram->sendMessage(
            $chatId,
            "✅ *تم تسجيل المصروف*\n"
            . "• المبلغ: *" . number_format((float) $expense->amount, 2) . " {$expense->currency}*\n"
            . "• بالعملة الأساسية: *" . number_format((float) $expense->amount_base, 2) . " {$expense->base_currency}*\n"
            . "• التصنيف: {$catLabel}\n"
            . "• الوصف: {$expense->description}"
            . $walletLine
            . $recurringLine,
            ['reply_markup' => json_encode(['inline_keyboard' => $keyboard])]
        );
    }

    protected function matchCategory(User $user, string $description): ?Category
    {
        $categories = Category::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->get();

        if ($description !== '') {
            foreach ($categories as $cat) {
                if (mb_stripos($description, $cat->name) !== false || mb_stripos($cat->name, $description) !== false) {
                    return $cat;
                }
            }

            $keywords = [
                'طعام' => ['غدا', 'غداء', 'عشا', 'عشاء', 'فطور', 'أكل', 'اكل', 'مطعم', 'قهوة', 'قهوه', 'كافيه', 'سوبرماركت', 'ماركت', 'خضار', 'لحمة', 'فراخ', 'خبز', 'عيش', 'شاي'],
                'مواصلات' => ['اوبر', 'أوبر', 'كريم', 'تاكسي', 'مترو', 'باص', 'ترام', 'مواصلات', 'بنزين', 'سولار', 'كارت مواصلات'],
                'فواتير' => ['نت', 'انترنت', 'إنترنت', 'كهرباء', 'كهربا', 'ماء', 'مياه', 'غاز', 'اشتراك', 'فاتورة', 'فاتوره', 'إيجار', 'ايجار', 'سكن', 'شحن', 'موبايل'],
                'تسوق' => ['ملابس', 'تسوق', 'شراء', 'سوق', 'هدية', 'هديه', 'احذية', 'شنطة'],
                'صحة' => ['صيدلية', 'صيدليه', 'دواء', 'دوا', 'دكتور', 'طبيب', 'مستشفى', 'تحليل', 'اشعة'],
                'ترفيه' => ['سينما', 'تذكرة', 'كافيه', 'لعب', 'رحلة', 'سفر'],
            ];

            foreach ($keywords as $catFragment => $words) {
                foreach ($words as $word) {
                    if (mb_stripos($description, $word) !== false) {
                        $found = $categories->first(fn ($c) => mb_stripos($c->name, $catFragment) !== false);
                        if ($found) {
                            return $found;
                        }
                    }
                }
            }
        }

        return $categories->first(fn ($c) => mb_stripos($c->name, 'أخرى') !== false) ?? $categories->first();
    }

    protected function extractCurrency(string $text, string $defaultCurrency): array
    {
        $patterns = [
            'USD' => '/(\$|دولار|امريكي|أمريكي|\busd\b)/ui',
            'TRY' => '/(₺|ليرة|ليره|تركي|\btry\b|\btl\b)/ui',
            'EGP' => '/(جنيه مصري|جنية مصري|جنيه|جنية|مصري|\begp\b|\bجم\b)/ui',
            'SAR' => '/(ريال سعودي|ريال|\bsar\b)/ui',
            'AED' => '/(درهم إماراتي|درهم اماراتي|درهم|\baed\b)/ui',
            'EUR' => '/(€|يورو|\beur\b)/ui',
            'KWD' => '/(دينار كويتي|دينار|\bkwd\b)/ui',
            'GBP' => '/(£|استرليني|إسترليني|\bgbp\b)/ui',
        ];

        foreach ($patterns as $code => $regex) {
            if (preg_match($regex, $text)) {
                $cleaned = trim((string) preg_replace($regex, '', $text));
                return [$code, $cleaned];
            }
        }

        if (preg_match('/\b([a-zA-Z]{3})\b/u', $text, $m)) {
            $code = strtoupper($m[1]);
            $cleaned = trim((string) preg_replace('/\b' . preg_quote($m[1], '/') . '\b/u', '', $text, 1));
            return [$code, $cleaned];
        }

        return [$defaultCurrency, $text];
    }

    protected function normalizeDigits(string $text): string
    {
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '٫'];
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٬'];
        $latin = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.'];

        $text = str_replace($arabic, $latin, $text);
        return str_replace($persian, $latin, $text);
    }

    protected function matchesAnyPhrase(string $text, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if (mb_stripos($text, $phrase) !== false) {
                return true;
            }
        }
        return false;
    }

    protected function quickReplyKeyboard(User $user): array
    {
        return [
            'keyboard' => [
                [['text' => '/summary'], ['text' => '/balance']],
                [['text' => '/debts'], ['text' => '/family']],
                [['text' => '/recurring'], ['text' => '/rates']],
                [['text' => '/export'], ['text' => '/login']],
            ],
            'resize_keyboard' => true,
        ];
    }

    protected function sendHelp(string $chatId, User $user): void
    {
        $this->telegram->sendMessage(
            $chatId,
            "📌 *أوامر بوت صرفي الذكي:*\n"
            . "• مصروف سريع: `250 try غدا` أو `صرفت 150 على القهوة`\n"
            . "• مصاريف متعددة: أرسل كل مصروف في سطر\n"
            . "• إيداع رصيد: `اودعت 500 دولار` أو `استلمت 3000 من دولار`\n"
            . "• حوالة أهل: `حوالة اهل من الوالد 500 دولار بسعر 34.5` (ويمكن إرسال صورة إثبات بعدها)\n"
            . "• تسجيل دين: `سلفت أحمد 500` أو `استلفت من علي 300`\n"
            . "• أزرار تفاعلية: أرسل الرقم فقط مثل `250`\n"
            . "• `/summary` — ملخص الشهر | `/balance` — الأرصدة\n"
            . "• `/debts` — الديون | `/family` — حوالات الأهل | `/recurring` — الفواتير\n"
            . "• `/rates` — أسعار الصرف | `/export` — تصدير CSV\n"
            . "• `/undo` — التراجع عن آخر مصروف | `/login` — دخول مباشر",
            ['reply_markup' => json_encode($this->quickReplyKeyboard($user))]
        );
    }
}
