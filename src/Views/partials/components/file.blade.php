@php
    /**
     * Exit when accessed directly.
     *
     * @package OWC_Mijn_Services
     */
    if (!defined('ABSPATH')) {
        exit();
    }

    use AchttienVijftien\Erling\Component;

    /**
     * @var string $extension
     * @var string $href
     * @var string $name
     * @var string $meta
     */

    /**
     * Note: this component is only meant to temporarily replace the NL Design component until the outstanding issues
     * have been fixed.
     */

    // The markup below is written by hand, so the stylesheet of the NL Design component is asked for separately.
    Component::style('@gemeente-denhaag/file');
@endphp

@if ($href)
    <a href="{{ $href }}" download="{{ $name }}" class="denhaag-file">
        <div class="denhaag-file__left">
            @if ($extension === 'pdf')
                <svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" fill="none" viewBox="0 0 24 24" class="denhaag-icon denhaag-file__icon" focusable="false" aria-hidden="true" shape-rendering="auto"><path fill="currentColor" d="M14.5 2.5q.083 0 .164.015.017.002.034.005l.048.011q.024.005.047.012.144.045.267.128l.074.056q.038.03.073.066l5 5c.181.18.293.43.293.707v11a3 3 0 0 1-3 3h-10a3 3 0 0 1-3-3v-14a3 3 0 0 1 3-3zm-7 2a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1v-10h-3a2 2 0 0 1-2-2v-3zm8 3h1.586L15.5 5.914z"></path></svg>
            @else
                <svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" fill="none" viewBox="0 0 24 25" class="denhaag-icon denhaag-file__icon" focusable="false" aria-hidden="true" shape-rendering="auto">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 3.5H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-14a2 2 0 0 0-2-2"></path>
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.5 10.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3M21 15.5l-5-5-11 11"></path>
                </svg>
            @endif
        </div>
        <div class="denhaag-file__right">
            <div class="denhaag-file__label">
                <span><bdi translate="no" class="utrecht-url-data">{{ $name }}</bdi></span><span> </span>@if ($meta)<span>({{ $meta }})</span>@endif
            </div>
            <div class="denhaag-file__link">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="1em" height="1em" class="denhaag-icon denhaag-file__link__icon" focusable="false" aria-hidden="true" shape-rendering="auto">
                    <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 13v4a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2v-4M5 8l5 5 5-5M10 13V1"></path>
                </svg>
                <div class="utrecht-link" tabindex="-1">{{ __('Download', 'owc-mijn-services') }}</div>
            </div>
        </div>
        <span role="status" aria-atomic="true" class="denhaag-file__sr-only"></span>
    </a>
@endif
