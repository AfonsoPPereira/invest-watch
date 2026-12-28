<x-mail::message>
# Maiores ganhos previstos a 3 meses

Dentro do risco que escolheu.

<x-mail::table>
| Investimento | Previsto | Intervalo provável | Risco |
|:--|--:|--:|:--|
@foreach ($alert->picks as $pick)
| {{ $pick['name'] }} | {{ $percent($pick['expected_return']) }} | {{ $percent($pick['low_return']) }} a {{ $percent($pick['high_return']) }} | {{ $risks[$pick['risk_level']] }} |
@endforeach
</x-mail::table>

O resultado fica fora do intervalo provável cerca de 1 em cada 5 vezes.

@if ($alert->gainers)
## O que mais subiu no último mês

<x-mail::table>
| Investimento | Último mês | Risco |
|:--|--:|:--|
@foreach ($alert->gainers as $gainer)
| {{ $gainer['name'] }} | {{ $percent($gainer['gain_month']) }} | {{ $risks[$gainer['risk_level']] }} |
@endforeach
</x-mail::table>

Ter subido não quer dizer que continue a subir.
@endif

<x-mail::button :url="config('app.url')">
Ver no Invest Watch
</x-mail::button>

São estimativas estatísticas, não são aconselhamento financeiro. Pode perder dinheiro. Para mudar ou desligar estes avisos, entre na aplicação.
</x-mail::message>
