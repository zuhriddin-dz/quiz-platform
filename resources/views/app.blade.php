<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{--
            The play loop posts answers with fetch(), not Inertia, so it reads
            the token from here. Without this tag every answer returns 419 and
            a run dies mid-question. See resources/js/composables/useCasualRun.ts.
        --}}
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title inertia>{{ config('app.name', 'Quiz') }}</title>

        {{--
            Two families, every weight the design actually uses. A weight that
            is NOT loaded gets synthesised by the browser, which distorts the
            face — so this list and the `@theme` families in app.css have to
            stay in step.

            Inter 400/500/600/700 — body and all interface text.
            Space Grotesk 500/600/700 — `.font-display`, never below 22px.

            Both verified present on Bunny with these weights.
        --}}
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link
            href="https://fonts.bunny.net/css?family=inter:400,500,600,700|space-grotesk:500,600,700"
            rel="stylesheet"
        />

        {{-- The kit's @routes directive is gone with Ziggy; this app uses
             plain URLs and Wayfinder instead. --}}
        @vite(['resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
