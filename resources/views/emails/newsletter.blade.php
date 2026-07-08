<x-mail::message>
{!! \Illuminate\Support\Str::markdown($newsletter->body) !!}

<small>Bạn nhận được email này vì đã đăng ký bản tin Babyshop.
[Hủy đăng ký]({{ route('shop.newsletter.unsubscribe', $subscriber->token) }})</small>
</x-mail::message>
