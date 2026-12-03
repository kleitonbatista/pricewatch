<x-mail::message>
    # Boa notícia, {{ $monitor->user->name }}!

    O produto que você está monitorando atingiu o seu preço-alvo.

    **Produto:** {{ $monitor->product->name }}
    **Loja:** {{ strtoupper($monitor->product->store) }}
    **Seu Preço-Alvo:** R$ {{ number_format((float) $monitor->target_price, 2, ',', '.') }}
    **Preço Atual:** **R$ {{ number_format((float) $monitor->product->current_price, 2, ',', '.') }}**

    <x-mail::button :url="$monitor->product->url">
        Ver Oferta na Loja
    </x-mail::button>

    Até breve,<br>
    {{ config('app.name') }}
</x-mail::message>
