{{-- ═══════════════════════════════════════════════════════════════
     PERSISTENT RED BANNER — Always visible when no rate today
════════════════════════════════════════════════════════════════ --}}
@php
    $todayRates = \App\Models\DailyRate::whereDate('effective_date', today())
                    ->where('status', 'active')
                    ->orderBy('sort_order')
                    ->get();
    $noRatesToday = $todayRates->isEmpty();
@endphp

@if($noRatesToday)
<div id="rateAlertBanner" style="
    background: linear-gradient(90deg,#dc2626,#b91c1c,#dc2626);
    background-size: 200%;
    animation: bannerSlide 3s linear infinite, pulseBar 2s ease-in-out infinite;
    color: #fff;
    padding: 9px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    font-size: 13px;
    font-weight: 500;
    position: sticky;
    top: 0;
    z-index: 1060;
    box-shadow: 0 2px 8px rgba(220,38,38,0.4);
">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span style="font-size:16px;animation:blink 1s step-start infinite;">⚠️</span>
        <span>
            <strong>Today's metal rates not updated!</strong>
            &nbsp;—&nbsp;
            <span style="opacity:0.9;">{{ \Carbon\Carbon::today()->format('l, d M Y') }}</span>
            &nbsp;|&nbsp;
            <span style="opacity:0.85;font-size:12px;">Please update rates before making any sales.</span>
        </span>
    </div>
    @can('create daily-rates')
    <a href="{{ route('daily-rates.create') }}"
       style="background:#fff;color:#dc2626;border:none;padding:5px 16px;
              border-radius:20px;font-size:12px;font-weight:700;
              text-decoration:none;white-space:nowrap;flex-shrink:0;
              box-shadow:0 2px 6px rgba(0,0,0,0.2);">
        + Add Rates Now
    </a>
    @endcan
</div>
<style>
@keyframes bannerSlide {
    0%   { background-position: 0% 50%; }
    100% { background-position: 200% 50%; }
}
@keyframes pulseBar {
    0%,100% { opacity:1; }
    50%      { opacity:0.92; }
}
@keyframes blink {
    0%,100% { opacity:1; }
    50%      { opacity:0; }
}
</style>
@endif

{{-- ══════════════════════════════════════════════
     HEADER  (ticker lives INSIDE the header bar)
═══════════════════════════════════════════════ --}}
<header class="nxl-header">
    <div class="header-wrapper" style="display:flex;align-items:center;">

        {{-- ════════ HEADER LEFT ════════ --}}
        <div class="header-left d-flex align-items-center gap-4" style="flex-shrink:0;">
            <a href="javascript:void(0);" class="nxl-head-mobile-toggler" id="mobile-collapse">
                <div class="hamburger hamburger--arrowturn">
                    <div class="hamburger-box">
                        <div class="hamburger-inner"></div>
                    </div>
                </div>
            </a>
            <div class="nxl-navigation-toggle">
                <a href="javascript:void(0);" id="menu-mini-button">
                    <i class="feather-align-left"></i>
                </a>
                <a href="javascript:void(0);" id="menu-expend-button" style="display:none;">
                    <i class="feather-arrow-right"></i>
                </a>
            </div>
            <div class="nxl-lavel-mega-menu-toggle d-flex d-lg-none">
                <a href="javascript:void(0);" id="nxl-lavel-mega-menu-open">
                    <i class="feather-align-left"></i>
                </a>
            </div>
            <div class="nxl-drp-link nxl-lavel-mega-menu">
                <div class="nxl-lavel-mega-menu-toggle d-flex d-lg-none">
                    <a href="javascript:void(0)" id="nxl-lavel-mega-menu-hide">
                        <i class="feather-arrow-left me-2"></i><span>Back</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- ════════ HEADER CENTER — RATES TICKER ════════ --}}
        <div class="d-none d-lg-flex align-items-center flex-fill mx-4" style="min-width:0;overflow:hidden;">

            @if($todayRates->isNotEmpty())
            {{-- Ticker pill --}}
            <div style="
                display: flex;
                align-items: center;
                width: 100%;
                max-width: 640px;
                background: #f1f5f9;
                border-radius: 50px;
                overflow: hidden;
                border: 1.5px solid #e2e8f0;
                height: 38px;
                box-shadow: inset 0 1px 3px rgba(0,0,0,0.05);
            ">
                {{-- "LIVE" badge --}}
                <div style="
                    background: linear-gradient(135deg, #f59e0b, #d97706);
                    color: #fff;
                    font-size: 9px;
                    font-weight: 900;
                    letter-spacing: 1.2px;
                    text-transform: uppercase;
                    padding: 0 14px;
                    height: 100%;
                    display: flex;
                    align-items: center;
                    gap: 4px;
                    flex-shrink: 0;
                    white-space: nowrap;
                ">
                    📊 LIVE RATES
                </div>

                {{-- Scrolling area --}}
                <div style="overflow:hidden; flex:1; height:100%; display:flex; align-items:center; position:relative;">
                    {{-- Fade edges --}}
                    <div style="position:absolute;left:0;top:0;bottom:0;width:20px;
                                background:linear-gradient(to right,#f1f5f9,transparent);z-index:2;pointer-events:none;"></div>
                    <div style="position:absolute;right:0;top:0;bottom:0;width:20px;
                                background:linear-gradient(to left,#f1f5f9,transparent);z-index:2;pointer-events:none;"></div>

                    <div class="header-ticker-track" style="
                        display: flex;
                        align-items: center;
                        animation: headerTicker 22s linear infinite;
                        white-space: nowrap;
                        width: max-content;
                    ">
                        @foreach([1,2] as $loop)
                            @foreach($todayRates as $rate)
                            <span style="
                                display: inline-flex;
                                align-items: center;
                                gap: 6px;
                                padding: 0 20px;
                                height: 38px;
                                border-right: 1px solid #e2e8f0;
                            ">
                                {{-- Metal icon --}}
                                <span style="font-size:15px;line-height:1;">{{ $rate->metal_icon }}</span>

                                {{-- Metal name --}}
                                <span style="font-weight:700;color:#0f172a;font-size:12px;">
                                    {{ strtoupper($rate->metal) }}
                                </span>

                                {{-- Purity chip --}}
                                <span style="
                                    background:#e2e8f0;
                                    color:#64748b;
                                    font-size:10px;
                                    font-weight:600;
                                    padding:1px 6px;
                                    border-radius:20px;
                                ">{{ $rate->purity }}</span>

                                {{-- Price --}}
                                <span style="
                                    font-weight:800;
                                    color:#16a34a;
                                    font-size:13px;
                                    letter-spacing:0.2px;
                                ">{{ $rate->currency }} {{ number_format($rate->rate, 2) }}</span>

                                {{-- Unit --}}
                                <span style="color:#94a3b8;font-size:10px;font-weight:500;">
                                    / {{ $rate->rate_per }}
                                </span>
                            </span>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </div>

            @else
            {{-- No rates warning pill --}}
            <div style="
                display:flex;align-items:center;gap:7px;
                background:#fee2e2;border:1.5px solid #fecaca;
                border-radius:50px;padding:0 16px;height:38px;
                font-size:12px;font-weight:600;color:#dc2626;white-space:nowrap;
            ">
                <span style="animation:blink 1s step-start infinite;font-size:14px;">⚠️</span>
                Rates not updated today
                @can('create daily-rates')
                <a href="{{ route('daily-rates.create') }}" style="
                    background:#dc2626;color:#fff;font-size:10px;font-weight:700;
                    padding:3px 12px;border-radius:20px;text-decoration:none;margin-left:4px;
                ">+ Add Now</a>
                @endcan
            </div>
            @endif
        </div>

        {{-- ════════ HEADER RIGHT ════════ --}}
        <div class="header-right" style="flex-shrink:0;">
            <div class="d-flex align-items-center">

                {{-- ── DAILY RATES BELL ── --}}
                <div class="nxl-h-item">
                    <div class="dropdown">
                        <a href="javascript:void(0);"
                           class="nxl-head-link me-0 position-relative"
                           data-bs-toggle="dropdown"
                           role="button"
                           data-bs-auto-close="outside"
                           title="Daily Metal Rates">

                            <i class="feather-trending-up {{ $noRatesToday ? 'rate-shake' : '' }}"></i>

                            @if($noRatesToday)
                            <span class="position-absolute"
                                  style="top:4px;right:4px;width:9px;height:9px;
                                         background:#ef4444;border-radius:50%;
                                         border:2px solid #fff;display:block;
                                         animation:pulseDot 1.2s ease-in-out infinite;"></span>
                            @else
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success"
                                  style="font-size:8px;padding:2px 5px;min-width:16px;">
                                {{ $todayRates->count() }}
                            </span>
                            @endif
                        </a>

                        {{-- Rates dropdown --}}
                        <div class="dropdown-menu dropdown-menu-end nxl-h-dropdown p-0"
                             style="min-width:300px;border-radius:14px;overflow:hidden;">

                            <div class="d-flex align-items-center justify-content-between px-3 py-3"
                                 style="background:linear-gradient(135deg,#f59e0b,#d97706);">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="feather-trending-up text-white fs-14"></i>
                                    <span class="fw-bold text-white fs-13">Daily Metal Rates</span>
                                </div>
                                <span class="badge bg-white text-warning fw-semibold fs-11">
                                    {{ \Carbon\Carbon::today()->format('d M Y') }}
                                </span>
                            </div>

                            @if($noRatesToday)
                            <div class="p-4 text-center">
                                <div style="font-size:38px;line-height:1;" class="mb-2">⚠️</div>
                                <p class="fw-bold text-danger mb-1 fs-13">Rates Not Updated!</p>
                                <p class="text-muted fs-12 mb-3">
                                    Today's metal rates are missing.<br>
                                    Please update before making any sales.
                                </p>
                                @can('create daily-rates')
                                <a href="{{ route('daily-rates.create') }}" class="btn btn-sm btn-danger w-100 mb-2">
                                    <i class="feather-plus me-1"></i> Add Today's Rate
                                </a>
                                @endcan
                                <a href="{{ route('daily-rates.index') }}" class="btn btn-sm btn-light w-100">
                                    <i class="feather-list me-1"></i> View All Rates
                                </a>
                            </div>
                            @else
                            <div class="p-2">
                                @foreach($todayRates as $rate)
                                <div class="d-flex align-items-center justify-content-between px-2 py-2 rounded-3 mb-1"
                                     style="background:#f8f9fa;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="d-flex align-items-center justify-content-center rounded-2 fw-bold"
                                             style="width:34px;height:34px;font-size:16px;
                                                    background:{{ $rate->avatar_color }}20;
                                                    border:1.5px solid {{ $rate->avatar_color }}40;">
                                            {{ $rate->metal_icon }}
                                        </div>
                                        <div>
                                            <p class="fw-semibold mb-0 fs-13 text-dark">{{ ucfirst($rate->metal) }}</p>
                                            <span class="text-muted fs-11">{{ $rate->purity }}</span>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <p class="fw-bold mb-0 fs-13" style="color:{{ $rate->avatar_color }};">
                                            {{ $rate->currency }} {{ number_format($rate->rate, 2) }}
                                        </p>
                                        <span class="text-muted fs-11">per {{ $rate->rate_per }}</span>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            <div class="border-top mx-2"></div>
                            <div class="d-flex gap-2 p-2">
                                @can('create daily-rates')
                                <a href="{{ route('daily-rates.create') }}" class="btn btn-sm btn-light-brand flex-fill">
                                    <i class="feather-plus me-1"></i>Add Rate
                                </a>
                                @endcan
                                <a href="{{ route('daily-rates.index') }}" class="btn btn-sm btn-primary flex-fill">
                                    <i class="feather-list me-1"></i>All Rates
                                </a>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- ── FULLSCREEN ── --}}
                <div class="nxl-h-item d-none d-sm-flex">
                    <div class="full-screen-switcher">
                        <a href="javascript:void(0);" class="nxl-head-link me-0"
                           onclick="$('body').fullScreenHelper('toggle');">
                            <i class="feather-maximize maximize"></i>
                            <i class="feather-minimize minimize"></i>
                        </a>
                    </div>
                </div>

                {{-- ── USER DROPDOWN ── --}}
                <div class="dropdown nxl-h-item">
                    <a href="javascript:void(0);" data-bs-toggle="dropdown" role="button" data-bs-auto-close="outside">
                        <img src="{{ asset('assets/images/avatar/1.png') }}" alt="user-image"
                             class="img-fluid user-avtar me-0" />
                    </a>
                    <div class="dropdown-menu dropdown-menu-end nxl-h-dropdown nxl-user-dropdown">
                        <div class="dropdown-header">
                            <div class="d-flex align-items-center">
                                <img src="{{ asset('assets/images/avatar/1.png') }}" alt="user-image"
                                     class="img-fluid user-avtar" />
                                <div>
                                    <h6 class="text-dark mb-0">
                                        {{ Auth::user()->name }}
                                        <span class="badge bg-soft-success text-success ms-1">Active</span>
                                    </h6>
                                    <span class="fs-12 fw-medium text-muted">{{ Auth::user()->email }}</span>
                                </div>
                            </div>
                        </div>
                        <form action="{{ route('logout') }}" method="POST" class="d-inline w-100">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="feather-log-out"></i>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>

            </div>
        </div>

    </div>
</header>

{{-- ══ ANIMATIONS ══ --}}
<style>
@keyframes headerTicker {
    0%   { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}
.header-ticker-track:hover {
    animation-play-state: paused;
    cursor: default;
}
@keyframes pulseDot {
    0%,100% { opacity:1; transform:scale(1); }
    50%      { opacity:0.5; transform:scale(1.6); }
}
@keyframes shakeAnim {
    0%,100% { transform:rotate(0deg); }
    20%      { transform:rotate(-18deg); }
    40%      { transform:rotate(18deg); }
    60%      { transform:rotate(-10deg); }
    80%      { transform:rotate(10deg); }
}
.rate-shake {
    display:inline-block;
    color:#ef4444 !important;
    animation:shakeAnim 1.8s ease-in-out infinite;
}
</style>

{{-- ══ POPUP MODAL — once per day, snooze 2hr ══ --}}
@if($noRatesToday && auth()->check())
<div class="modal fade" id="dailyRateAlertModal" tabindex="-1"
     data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius:20px;overflow:hidden;">
            <div style="height:5px;background:linear-gradient(90deg,#f59e0b,#ef4444,#f59e0b);
                        background-size:200%;animation:modalBar 2s linear infinite;"></div>
            <div class="modal-body text-center p-5">
                <div class="mb-3 d-flex align-items-center justify-content-center mx-auto rounded-circle"
                     style="width:72px;height:72px;background:#fee2e2;font-size:36px;
                            animation:shakeAnim 1.8s ease-in-out infinite;">
                    💰
                </div>
                <h5 class="fw-bold text-danger mb-1">Rates Not Updated!</h5>
                <p class="text-muted fs-13 mb-2">
                    Today's metal rates have <strong>not been entered</strong> yet.
                </p>
                <div class="badge bg-soft-warning text-warning fs-12 mb-4 px-3 py-2">
                    📅 {{ \Carbon\Carbon::today()->format('l, d M Y') }}
                </div>
                <div class="bg-light rounded-3 p-3 mb-4 text-start">
                    <p class="text-muted fs-12 fw-semibold mb-2 text-uppercase">Missing Rates For:</p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge bg-soft-warning text-warning px-2 py-1">🥇 Gold</span>
                        <span class="badge bg-soft-secondary text-secondary px-2 py-1">🥈 Silver</span>
                        <span class="badge bg-soft-info text-info px-2 py-1">💎 Platinum</span>
                    </div>
                </div>
                @can('create daily-rates')
                <a href="{{ route('daily-rates.create') }}" class="btn btn-warning w-100 mb-2 fw-semibold">
                    <i class="feather-plus me-2"></i>Add Today's Rates Now
                </a>
                @endcan
                <button type="button" class="btn btn-light w-100 fs-13"
                        data-bs-dismiss="modal" onclick="snoozeAlert()">
                    <i class="feather-clock me-2"></i>Remind Me in 2 Hours
                </button>
            </div>
        </div>
    </div>
</div>
<style>
@keyframes modalBar {
    0%   { background-position:0% 50%; }
    100% { background-position:200% 50%; }
}
</style>
<script>
(function () {
    var dayKey    = 'rateAlert_{{ today()->format("Ymd") }}';
    var snoozeKey = dayKey + '_snooze';

    window.snoozeAlert = function () {
        sessionStorage.setItem(snoozeKey, Date.now());
    };

    document.addEventListener('DOMContentLoaded', function () {
        var shown    = sessionStorage.getItem(dayKey);
        var snoozed  = sessionStorage.getItem(snoozeKey);
        var inSnooze = snoozed && (Date.now() - parseInt(snoozed)) < (2 * 60 * 60 * 1000);

        if (!shown && !inSnooze) {
            sessionStorage.setItem(dayKey, '1');
            setTimeout(function () {
                new bootstrap.Modal(document.getElementById('dailyRateAlertModal')).show();
            }, 800);
        }
    });
})();
</script>
@endif