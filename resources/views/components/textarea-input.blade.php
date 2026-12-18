@props(['disabled' => false])

<textarea @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm text-gray-900 placeholder:text-gray-400 px-3 py-2.5 h-[120px]']) }}>{{ $slot }}</textarea>
