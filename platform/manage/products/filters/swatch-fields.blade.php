<span class="inline-flex items-center gap-1.5" data-swatch-fields data-fallback="{{ $automaticHex ?? '' }}">
    <input type="color" value="{{ $swatchHex ?? $automaticHex ?? '#808080' }}" data-swatch-picker
        aria-label="Pick a hex color for {{ $swatchLabel }}"
        class="h-8 w-8 cursor-pointer rounded border border-border bg-white p-0.5">
    <input type="text" name="swatch_hex" value="{{ $swatchHex ?? '' }}" data-swatch-hex
        placeholder="{{ $automaticHex ?? '#RRGGBB' }}" maxlength="7" spellcheck="false" autocomplete="off"
        pattern="#?([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})"
        aria-label="Hex value for {{ $swatchLabel }}"
        class="h-8 w-24 rounded border border-border px-2 font-mono text-xs">
</span>
