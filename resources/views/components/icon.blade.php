@props(['name'])
@php
    $paths = [
        'alert' => 'M12 3 2 21h20ZM12 10v4m0 3v.1',
        'moon' => 'M21 14A9 9 0 0 1 10 3a9 9 0 1 0 11 11Z',
        'sun' => 'M17 12a5 5 0 1 1-10 0 5 5 0 1 1 10 0M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1 1m12 12 1 1M5 19l1-1M18 6l1-1',
        'person' => 'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21a8 7 0 0 1 16 0Z',
        'home' => 'M3 10 12 3l9 7v10H15v-7H9v7H3Z',
        'camp' => 'M2 20 13.5 3M22 20 10.5 3M2 20h20M8 20l4-7 4 7',
        'file' => 'M14 2H5v20h14V7Zm0 0v6h5M9 12h6M9 16h4',
        'box' => 'm12 2 9 5v10l-9 5-9-5V7Zm-9 5 9 5 9-5m-9 5v10M7.5 4.5l9 5',
        'truck' => 'M3 17V5h11v12H9m5-9h4l4 5v4h-2m-4 0h-2M9 18a2 2 0 1 1-4 0 2 2 0 1 1 4 0m11 0a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
        'reports' => 'M3 3v18h18M8 16v-5m5 5V4m5 12V8',
        'chat' => 'M21 15a3 3 0 0 1-3 3H9l-6 4V6a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3ZM8 9h8m-8 4h4',
        'users' => 'M13 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0M2 21a7 6 0 0 1 14 0M17 5a3.5 3.5 0 0 1 0 7m1 3a6 6 0 0 1 4 6',
        'audit' => 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 7v5l3 2',
        'check' => 'm4 12 5 5L20 6',
        'arrow' => 'M20 12H4m7-7-7 7 7 7',
        'out' => 'M5 19 19 5M7 5h12v12',
        'warehouse' => 'M2 9l10-6 10 6v12H2ZM6 21V11h12v10M6 15h12M6 18h12',
        'needs' => 'M5 4h14v17H5ZM8 9h8m-8 4h8m-8 4h5',
        'bell' => 'M4 17h16l-2-3V9a6 6 0 0 0-12 0v5ZM10 20q2 3 4 0',
        'menu' => 'M3 6h18M3 12h18M3 18h18',
        'search' => 'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0m-2 5 6 6',
        'download' => 'M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5',
        'copy' => 'M8 8h12v13H8ZM4 16V3h12',
        'building' => 'M2 21h20M5 21V4h14v17M9 8h1m4 0h1m-6 4h1m4 0h1m-5 9v-5h4v5',
    ];
@endphp
<svg @class(['icon', 'icon-arrow' => $name === 'arrow']) aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    <path d="{{ $paths[$name] ?? $paths['users'] }}"/>
</svg>
