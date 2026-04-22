@php
    $logo = \App\Models\GlobalSetting::get('system_logo', '/images/college_logo.png');
@endphp
<img src="{{ asset($logo) }}" {{ $attributes->merge(['class' => 'object-contain', 'alt' => 'College Logo']) }} onerror="this.src='https://ui-avatars.com/api/?name=KMSP&color=FFFFFF&background=1E1B4B'">
