@props([
  'name' => 'pin',
  'label' => null,
  'autofocus' => false,
  'disabled' => false,
  'required' => true,
  'showToggle' => true,
])

<div class="pin-grup space-y-1.5" data-pin-group>
  @if ($label || $showToggle)
    <div class="flex items-center justify-between gap-2 text-xs">
      @if ($label)
        <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $label }}</span>
      @else
        <span class="text-gray-500 dark:text-gray-400">PIN 6 angka</span>
      @endif
      @if ($showToggle && ! $disabled)
        <button type="button" data-pin-toggle class="font-semibold text-green-800 hover:underline dark:text-green-400" aria-pressed="false">
          Lihat
        </button>
      @endif
    </div>
  @endif

  <input type="hidden" name="{{ $name }}" value="" data-pin-hidden @disabled($disabled)>

  <div class="pin-kotak-grid" role="group" aria-label="{{ $label ?? 'Masukkan 6 angka PIN' }}">
    @for ($i = 0; $i < 6; $i++)
      <input
        type="password"
        inputmode="numeric"
        pattern="[0-9]"
        maxlength="1"
        autocomplete="off"
        aria-label="{{ ($label ?? 'PIN') . ' digit ke-' . ($i + 1) }}"
        data-pin-digit="{{ $i }}"
        class="pin-kotak"
        @if ($autofocus && $i === 0 && ! $disabled) autofocus @endif
        @required($required)
        @disabled($disabled)
      >
    @endfor
  </div>
</div>
