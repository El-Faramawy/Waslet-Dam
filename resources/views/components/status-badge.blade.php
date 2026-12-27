@props(['status'])
@php
    $map = [
        'pending' => ['class' => 'bg-warning text-dark', 'label' => 'قيد الانتظار'],
        'accepted' => ['class' => 'bg-info', 'label' => 'مقبول'],
        'done' => ['class' => 'bg-success', 'label' => 'مكتمل'],
        'cancelled' => ['class' => 'bg-danger', 'label' => 'ملغي'],
        'open' => ['class' => 'bg-primary', 'label' => 'مفتوح'],
        'matched' => ['class' => 'bg-success', 'label' => 'تم التطابق'],
        'closed' => ['class' => 'bg-secondary', 'label' => 'مغلق'],
        'offered' => ['class' => 'bg-primary', 'label' => 'عرض متاح'],
        'selected' => ['class' => 'bg-success', 'label' => 'مختار'],
        'not_selected' => ['class' => 'bg-secondary', 'label' => 'لم يُختر'],
        'declined' => ['class' => 'bg-danger', 'label' => 'معتذر'],
        'withdrawn' => ['class' => 'bg-secondary', 'label' => 'مسحوب'],
    ];
    $meta = $map[$status] ?? ['class' => 'bg-secondary', 'label' => $status];
@endphp
<span {{ $attributes->class(['badge', $meta['class']]) }}>{{ $meta['label'] }}</span>
