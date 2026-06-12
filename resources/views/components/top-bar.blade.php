<header class="w-full border-b border-gray-200 bg-white shadow-md">

    <div class="flex items-center justify-between px-8 py-4">

        <div class="flex w-24 items-center">
            <img src="{{ asset('images/zimba_logo.png') }}"
                 alt="Zimba Town Council"
                 class="h-20 w-20 object-contain">
        </div>

        <div class="flex-1 px-4 text-center">
            <h1 class="text-xl font-bold uppercase tracking-wide text-gray-900">
                Ministry of Local Government and Rural Development
            </h1>

            <h2 class="mt-1 text-2xl font-extrabold text-blue-900">
                Zimba Town Council
            </h2>

            <p class="mt-1 text-sm text-gray-800">
                Electronic Workflow and Approval Management System
            </p>
        </div>

        <div class="flex w-64 items-center justify-end gap-4">
            @php
                $notificationQuery = auth()->user()->systemNotifications();
                $unreadNotifications = (clone $notificationQuery)
                    ->where('is_read', false)
                    ->count();
                $recentNotifications = (clone $notificationQuery)
                    ->latest()
                    ->limit(5)
                    ->get();
                $latestNotificationId = (int) ($recentNotifications->first()?->id ?? 0);
            @endphp

            <div class="relative"
                 x-data="notificationBell(
                    {{ $unreadNotifications }},
                    {{ $latestNotificationId }},
                    @js(route('notifications.status'))
                 )"
                 @click.outside="open = false">
                <button
                    type="button"
                    class="relative rounded-full p-2 text-gray-600 hover:bg-gray-100 hover:text-blue-900"
                    aria-label="Open notifications"
                    @click="toggle()">
                    <i data-lucide="bell" class="h-6 w-6"></i>

                    <span x-show="unreadCount > 0"
                          x-cloak
                          class="absolute -right-1 -top-1 min-w-5 rounded-full bg-red-600 px-1.5 py-0.5 text-center text-xs font-bold text-white"
                          x-text="unreadCount > 99 ? '99+' : unreadCount"></span>
                </button>

                <div
                    x-cloak
                    x-show="open"
                    x-transition
                    class="absolute right-0 z-50 mt-3 w-96 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3">
                        <div>
                            <h3 class="font-bold text-gray-900">Notifications</h3>
                            <p class="text-xs text-gray-500"
                               x-text="`${unreadCount} unread`"></p>
                        </div>

                        <form x-show="unreadCount > 0"
                              action="{{ route('notifications.read-all') }}"
                              method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="text-sm font-semibold text-blue-700 hover:text-blue-900">
                                Mark all read
                            </button>
                        </form>
                    </div>

                    <div class="max-h-96 overflow-y-auto">
                        @forelse($recentNotifications as $notification)
                            @php($destination = $notification->destinationUrl())

                            @if($destination)
                                <a
                                    href="{{ route('notifications.open', $notification) }}"
                                    class="block border-b border-gray-100 px-4 py-3 hover:bg-gray-50 {{ $notification->is_read ? '' : 'bg-blue-50' }}">
                            @else
                                <div class="border-b border-gray-100 px-4 py-3 {{ $notification->is_read ? '' : 'bg-blue-50' }}">
                            @endif

                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-semibold text-gray-900">
                                            {{ $notification->title }}
                                        </p>
                                        <p class="mt-1 text-sm text-gray-600">
                                            {{ $notification->message }}
                                        </p>
                                    </div>

                                    @unless($notification->is_read)
                                        <span class="mt-1 h-2.5 w-2.5 flex-none rounded-full bg-blue-600"></span>
                                    @endunless
                                </div>

                                <div class="mt-2 flex items-center justify-between text-xs">
                                    <span class="font-medium text-blue-700">
                                        {{ $notification->category }}
                                    </span>
                                    <span class="text-gray-500">
                                        {{ $notification->created_at->diffForHumans() }}
                                    </span>
                                </div>

                            @if($destination)
                                </a>
                            @else
                                </div>
                            @endif
                        @empty
                            <p class="px-4 py-8 text-center text-sm text-gray-500">
                                No notifications found.
                            </p>
                        @endforelse
                    </div>

                    <a
                        href="{{ route('notifications.index') }}"
                        class="block bg-gray-50 px-4 py-3 text-center text-sm font-semibold text-blue-700 hover:bg-gray-100">
                        View all notifications
                    </a>
                </div>
            </div>

            <div class="text-right">
                <p class="text-sm text-gray-500">
                    Logged in as
                </p>

                <p class="font-bold text-gray-800">
                    {{ optional(Auth::user()->role)->name }}
                </p>
            </div>

            <img src="{{ asset('images/coat_of_arms.png') }}"
                 alt="Zambia Coat of Arms"
                 class="h-20 w-20 object-contain">

        </div>

    </div>

</header>

<script>
function notificationBell(initialUnread, initialLatestId, statusUrl) {
    return {
        open: false,
        unreadCount: initialUnread,
        latestId: initialLatestId,
        listNeedsRefresh: false,
        audioReady: false,
        pendingChime: false,
        timer: null,
        init() {
            window.addEventListener('pointerdown', () => {
                this.audioReady = true;
                if (this.pendingChime) {
                    this.playChime();
                    this.pendingChime = false;
                }
            }, { once: true });

            this.timer = window.setInterval(() => this.check(), 15000);
        },
        async check() {
            try {
                const response = await fetch(statusUrl, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });

                if (!response.ok) return;

                const status = await response.json();
                this.unreadCount = Number(status.unread_count) || 0;

                if (Number(status.latest_id) > this.latestId) {
                    this.latestId = Number(status.latest_id);
                    this.listNeedsRefresh = true;

                    if (this.audioReady) {
                        this.playChime();
                    } else {
                        this.pendingChime = true;
                    }
                }
            } catch (error) {
                // Keep notifications unobtrusive when connectivity is interrupted.
            }
        },
        toggle() {
            if (this.listNeedsRefresh) {
                window.location.reload();
                return;
            }

            this.open = !this.open;
        },
        playChime() {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            if (!AudioContext) return;

            const context = new AudioContext();
            const oscillator = context.createOscillator();
            const gain = context.createGain();

            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(740, context.currentTime);
            oscillator.frequency.setValueAtTime(880, context.currentTime + 0.12);
            gain.gain.setValueAtTime(0.0001, context.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.12, context.currentTime + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, context.currentTime + 0.28);

            oscillator.connect(gain);
            gain.connect(context.destination);
            oscillator.start();
            oscillator.stop(context.currentTime + 0.3);
            oscillator.addEventListener('ended', () => context.close());
        }
    };
}
</script>
