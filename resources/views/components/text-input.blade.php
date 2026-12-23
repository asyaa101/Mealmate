@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 focus:border-sage focus:ring-sage rounded-md shadow-sm']) }}>
