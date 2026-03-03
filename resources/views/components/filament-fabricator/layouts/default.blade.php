@props(['page'])
{{-- <x-filament-fabricator::layouts.base :title="$page->title"> --}}
    {{-- Header Here --}}

    <x-filament-fabricator::page-blocks :blocks="$page->blocks" />

     {{-- Footer Here --}}
{{-- </x-filament-fabricator::layouts.base> --}}







{{-- @props(['page'])

@extends('frontend.inc.layout')

@section('content')

    <body class="">

        <div class="svg-placeholder"
            style="border: 0; clip: rect(0 0 0 0); height: 1px;
        margin: -1px; overflow: hidden; padding: 0;
        position: absolute; width: 1px;">
        </div>
        <script>
            document
                .querySelector('.svg-placeholder')
                .innerHTML = SVG_SPRITE;
        </script>

        <input type="checkbox" class="d-none" id="search_toggle">
        <input type="checkbox" class="d-none" id="menu_toggle">

        @include('frontend.inc.header')
        <div id="all_parts">
            
            <x-filament-fabricator::page-blocks :blocks="$page->blocks" />

        </div>

    </body>

    </html>
@section('content') --}}
