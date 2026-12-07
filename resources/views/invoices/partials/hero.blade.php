@php
    $heroSteps = $steps ?? ['بيانات الفاتورة', 'الأصناف', 'الدفع والحفظ'];
@endphp

<div class="invoice-hero">
    <div>
        <span class="hero-eyebrow">{{ $eyebrow ?? 'الفواتير' }}</span>
        <h3>{{ $title ?? 'فاتورة جديدة' }}</h3>
        <p>{{ $subtitle ?? 'أدخل بيانات الفاتورة والأصناف ثم راجع الإجماليات قبل الحفظ.' }}</p>
    </div>

    @if (count($heroSteps))
        <div class="hero-steps">
            @foreach ($heroSteps as $step)
                <span class="hero-step"><span>{{ $loop->iteration }}</span>{{ $step }}</span>
            @endforeach
        </div>
    @endif
</div>
