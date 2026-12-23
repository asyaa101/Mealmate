@props(['title'])
<x-app-layout>
    <x-slot name="header"><h1 class="font-semibold text-xl text-forest">{{ $title }}</h1></x-slot>
    <div class="page">{{ $slot }}</div>
</x-app-layout>
