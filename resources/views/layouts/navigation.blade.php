@php
    $navLinks = [
        ['route' => 'dashboard', 'label' => 'لوحة التحكم', 'icon' => '🏠', 'active' => 'dashboard'],
        ['route' => 'expenses.index', 'label' => 'المصاريف', 'icon' => '🧾', 'active' => 'expenses.*'],
        ['route' => 'wallets.index', 'label' => 'المحافظ والرصيد', 'icon' => '👛', 'active' => 'wallets.*'],
        ['route' => 'categories.index', 'label' => 'التصنيفات والميزانية', 'icon' => '🏷️', 'active' => 'categories.*'],
        ['route' => 'recurring.index', 'label' => 'الفواتير المتكررة', 'icon' => '🔁', 'active' => 'recurring.*'],
        ['route' => 'debts.index', 'label' => 'الديون', 'icon' => '🤝', 'active' => 'debts.*'],
        ['route' => 'family-transfers.index', 'label' => 'حوالات الأهل', 'icon' => '👪', 'active' => 'family-transfers.*'],
        ['route' => 'savings.index', 'label' => 'الحصاله', 'icon' => '🎯', 'active' => 'savings.*'],
        ['route' => 'reports.index', 'label' => 'التقارير', 'icon' => '📊', 'active' => 'reports.*'],
        ['route' => 'settings.index', 'label' => 'الإعدادات وتلجرام', 'icon' => '⚙️', 'active' => 'settings.*'],
    ];
@endphp

<!-- Mobile Top Bar -->
<div class="lg:hidden bg-white border-b border-slate-200 sticky top-0 z-30 px-4 h-14 flex items-center justify-between">
    <div class="flex items-center gap-3">
        <button @click="sidebarOpen = true" type="button" class="p-2 -mr-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="فتح القائمة">
            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-extrabold text-lg text-indigo-600">
            <span>Sarfy</span>
            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ Auth::user()->isPro() ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }}">
                {{ Auth::user()->isPro() ? 'PRO' : 'FREE' }}
            </span>
        </a>
    </div>

    <div class="flex items-center gap-2">
        <span class="text-xs font-bold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700">
            {{ Auth::user()->base_currency }}
        </span>
        <a href="{{ route('profile.edit') }}" class="text-xs font-semibold text-slate-700 px-2 py-1 rounded-lg hover:bg-slate-100">
            {{ Auth::user()->name }}
        </a>
    </div>
</div>

<!-- Mobile Drawer Backdrop -->
<div x-show="sidebarOpen" x-cloak
     @click="sidebarOpen = false"
     class="fixed inset-0 bg-slate-900/40 z-40 lg:hidden"
     x-transition:enter="transition-opacity ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"></div>

<!-- Sidebar (Desktop static + Mobile slide-over) -->
<aside :class="sidebarOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'"
       class="fixed inset-y-0 right-0 z-50 w-64 bg-white border-l border-slate-200 flex flex-col justify-between transition-transform duration-200 ease-in-out lg:static lg:z-auto lg:shrink-0">
    <div class="p-4 overflow-y-auto flex-1">
        <!-- Brand -->
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-extrabold text-xl text-indigo-600">
                <span>Sarfy</span>
                <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ Auth::user()->isPro() ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }}">
                    {{ Auth::user()->isPro() ? 'PRO' : 'FREE' }}
                </span>
            </a>
            <div class="flex items-center gap-1.5">
                <span class="text-xs font-bold px-2 py-1 rounded-lg bg-slate-100 text-slate-700">
                    {{ Auth::user()->base_currency }}
                </span>
                <button @click="sidebarOpen = false" type="button" class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100" aria-label="إغلاق القائمة">
                    <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Navigation Links -->
        <nav class="space-y-1">
            @foreach ($navLinks as $link)
                <a href="{{ route($link['route']) }}"
                   @click="sidebarOpen = false"
                   class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs($link['active']) ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <span class="text-base">{{ $link['icon'] }}</span>
                    <span>{{ $link['label'] }}</span>
                </a>
            @endforeach
        </nav>
    </div>
   
            
											<div style="text-align: center; margin-top: 10px;">
              
											<p style="color: #666; font-size: 12px; margin: 5px 0;">
												Made with ❤️ by <a href="https://moshelmy.xo.je/?ref=Sarfy" style="color: #007bff; text-decoration: none; font-weight: bold;" target="_blank">moshelmy</a>
                                        
											</p>
										</div>
										
    

    <!-- User Footer -->
    <div class="p-4 border-t border-slate-100 bg-slate-50/70 space-y-2">
        
        <div class="flex items-center justify-between">
            <span class="text-sm font-bold text-slate-800 truncate">{{ Auth::user()->name }}</span>
            <a href="{{ route('profile.edit') }}" class="text-xs font-semibold text-indigo-600 hover:underline">الملف الشخصي</a>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full text-center px-3 py-2 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 text-xs font-bold text-rose-600 transition">
                تسجيل الخروج
            </button>
        </form>
    </div>

</aside>
