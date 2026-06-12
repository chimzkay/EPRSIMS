<div class="mt-4">
    <h4 class="mb-2 text-sm font-semibold text-gray-700">Attachments</h4>
    @forelse($attachments as $attachment)
        <a href="{{ route('attachments.view', $attachment) }}"
           target="_blank"
           class="mr-3 inline-block text-sm font-semibold text-blue-700 hover:underline">
            {{ $attachment->file_name }}
        </a>
    @empty
        <span class="text-sm text-gray-500">No attachments.</span>
    @endforelse
</div>
