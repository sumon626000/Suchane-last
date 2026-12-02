@props(['bn' => '', 'en' => ''])
<span {{ $attributes }} data-copy-bn="{{ $bn }}" data-copy-en="{{ $en }}">{{ app()->isLocale('en') ? $en : $bn }}</span>
