@aware(['page'])

@props([
    'content' => [],
])
<div class="px-4 py-4 md:py-8">
    <div class="max-w-7xl mx-auto">
        <div style="margin-bottom: 50px" class="container-fluid">
            <h1  style="color: #512214;
            text-align: center;
            margin-bottom: 4.8rem;
            font-size: 48px;
            "> {{ $page->title }}</h1>
            <h2 class="text-center">
                {!! $content[app()->getLocale()] ?? '' !!}
            </h2>
        </div>
    </div>
</div>
