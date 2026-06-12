<div class="rounded border bg-gray-50 p-4">
    <p class="mb-2 text-sm font-semibold">Recipient / Drawer Digital Signature</p>
    <canvas x-ref="pad" width="560" height="160"
            @pointerdown="start"
            @pointermove="draw"
            @pointerup="stop"
            @pointerleave="stop"
            class="h-40 w-full touch-none rounded border bg-white"></canvas>
    <div class="mt-2 flex items-center gap-3">
        <button type="button" @click="clear"
                class="font-semibold text-red-700">Clear Signature</button>
        <span class="text-xs text-gray-500">Sign inside the box using a mouse or touchscreen.</span>
    </div>
    <input type="hidden" name="signature_type" value="drawn">
    <input type="hidden" name="signature_data" x-model="data">
</div>
