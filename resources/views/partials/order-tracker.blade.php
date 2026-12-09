{{-- Visual tracking timeline for an order. Expects $order. --}}
@if($order->status === \App\Enums\OrderStatus::Cancelled)
    <p class="rounded-xl bg-stone-100 px-4 py-3 text-sm text-ink-600">This order was cancelled.</p>
@else
    <ol class="grid grid-cols-4 gap-2 text-center text-[11px] sm:grid-cols-7">
        @foreach(\App\Enums\OrderStatus::trackingSteps() as $step)
            @php $done = $order->status->progress() >= $step->progress(); @endphp
            <li class="flex flex-col items-center gap-1.5">
                <span class="flex h-7 w-7 items-center justify-center rounded-full {{ $done ? 'bg-blush-700 text-white' : 'bg-beige-100 text-ink-400' }}">@if($done)<x-icon name="check" class="h-3.5 w-3.5" />@else{{ $loop->iteration }}@endif</span>
                <span class="{{ $done ? 'text-ink-800' : 'text-ink-400' }}">{{ $step->label() }}</span>
            </li>
        @endforeach
    </ol>
@endif
