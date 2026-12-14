@props(['messages' => []])

<div {{ $attributes }} @if (! $messages) hidden @endif>
    @foreach ((array) $messages as $message)
        <p class="text-sm text-red-600 dark:text-red-500">{{ $message }}</p>
    @endforeach
</div>
