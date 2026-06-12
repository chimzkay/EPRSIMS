@extends('layouts.app')

@section('content')

<div class="rounded-lg bg-white p-6 shadow">

    @if(session('success'))
        <div class="mb-4 rounded border border-green-200 bg-green-50 px-4 py-3 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 rounded border border-red-200 bg-red-50 px-4 py-3 text-red-800">
            {{ session('error') }}
        </div>
    @endif

    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Notifications
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Approval, return, resubmission, and system updates.
            </p>
        </div>

        @if(auth()->user()->unreadSystemNotifications()->exists())
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                <button
                    type="submit"
                    class="rounded bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700">
                    Mark All Read
                </button>
            </form>
        @endif
    </div>

    @forelse($notifications as $notification)

        <div class="border-b border-gray-200 py-5 {{ $notification->is_read ? '' : 'bg-blue-50 px-4' }}">
            <div class="flex items-start justify-between gap-6">
                <div>
                    <div class="flex items-center gap-3">
                        <h3 class="font-semibold text-gray-900">
                            {{ $notification->title }}
                        </h3>

                        <span @class([
                            'rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-blue-100 text-blue-800' => $notification->category === 'Approval',
                            'bg-red-100 text-red-800' => $notification->category === 'Return',
                            'bg-amber-100 text-amber-800' => $notification->category === 'Resubmission',
                            'bg-gray-100 text-gray-700' => $notification->category === 'System',
                        ])>
                            {{ $notification->category }}
                        </span>
                    </div>

                    <p class="mt-2 text-gray-600">
                        {{ $notification->message }}
                    </p>

                    <p class="mt-2 text-xs text-gray-500">
                        {{ $notification->created_at->format('d M Y, H:i') }}
                    </p>
                </div>

                <div class="flex flex-none items-center gap-2">
                    @if($notification->destinationUrl())
                        <a
                            href="{{ route('notifications.open', $notification) }}"
                            class="rounded bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                            Open Memo
                        </a>
                    @endif

                    @unless($notification->is_read)
                        <form
                            action="{{ route('notifications.read', $notification) }}"
                            method="POST">
                            @csrf

                            <button
                                type="submit"
                                class="rounded border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                Mark as Read
                            </button>
                        </form>
                    @endunless
                </div>
            </div>
        </div>

    @empty

        <p class="py-8 text-center text-gray-500">No notifications found.</p>

    @endforelse

    <div class="mt-6">
        {{ $notifications->links() }}
    </div>

</div>

@endsection
