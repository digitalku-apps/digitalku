@php $brand = app(\Digitalku\Core\Branding\BrandStyles::class); @endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="{{ $brand->fontUrl() }}">
<style>{!! $brand->css() !!}</style>
