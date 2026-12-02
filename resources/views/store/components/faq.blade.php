{{-- What people ask before ordering, from /terms and the family's own answers. How to order is the
     timeline above, so it is not asked again here. One answer open at a time where the browser
     groups <details> by name; elsewhere each opens on its own. --}}
@php
    $terms = route('store.terms', absolute: false);
    $questions = [
        ['Porque é que o preço é sob consulta?',
            'Muitas peças são feitas à medida, e o preço muda com o tamanho e as cores. O preço que lhe damos é o total da peça; os portes, quando os há, dizemos-lhe à parte antes de confirmar.'],
        ['É preciso pagar alguma coisa antes?',
            'Nas peças feitas por encomenda, sim: pedimos um sinal antes de começar. Perguntar e combinar não custa nada.'],
        ['Como posso pagar?',
            'Por MB WAY, transferência bancária, referência Multibanco, cartão ou em numerário. Passamos fatura-recibo de cada venda.'],
        ['Quanto tempo demora uma peça?',
            'Depende da peça. Dizemos-lhe o prazo antes de confirmar, e é esse que fica combinado.'],
        ['Como recebo a peça?',
            'Pode levantá-la na oficina, em Viana do Castelo, recebê-la em mão na zona de Viana ou numa feira onde estejamos, ou enviamos por CTT ou transportadora para qualquer morada, com os portes orçamentados em cada encomenda.'],
        ['Posso pedir outra cor, um nome ou outro tamanho?',
            'Muitas vezes é possível. Diga-nos o que imagina e respondemos com o que conseguimos fazer.'],
        ['E se mudar de ideias?',
            'Numa peça já feita, comprada à distância, tem 14 dias a contar da receção para desistir, sem ter de dar uma razão. As peças feitas por encomenda ou personalizadas não se podem devolver por desistência, como prevê a lei.',
            [$terms.'#returns', 'Ver as devoluções']],
        ['E se a peça tiver um defeito?',
            'Fale connosco. Todas as peças têm a garantia legal para defeitos: pode pedir a reparação ou a substituição e, quando nenhuma for possível, a redução do preço ou a devolução do dinheiro.',
            [$terms.'#warranty', 'Ver a garantia']],
    ];
    $ask = $contact->whatsappUrl() ?? ($contact->email ? 'mailto:'.$contact->email : '#contacts');
@endphp

<section class="container store-band store-band-last" id="perguntas" aria-labelledby="h-perguntas">
    <div class="faq-layout">
        <div class="faq-intro">
            <p class="eyebrow eyebrow-accent">Perguntas frequentes</p>
            <h2 class="store-heading mb-3" id="h-perguntas">Antes de encomendar</h2>
            <p class="lead-text-sm mb-4">
                Encomendar uma peça feita à mão é uma conversa. Aqui fica o que costumam perguntar-nos;
                o resto está em <a href="{{ $terms }}">Encomendas e condições</a>.
            </p>

            <div class="card faq-ask">
                <span class="disc disc-md disc-calm"><x-icon name="message-circle"/></span>
                <h3 class="faq-ask-title">Não encontra a sua pergunta?</h3>
                <p class="mb-3">Escreva-nos. Respondemos em um ou dois dias.</p>
                <a class="btn btn-primary align-self-stretch align-self-md-start" href="{{ $ask }}"
                   @if ($contact->whatsappUrl()) target="_blank" rel="noopener" @endif>
                    <x-icon name="message-circle"/><span>Falar connosco</span>
                </a>
            </div>
        </div>

        <div class="faq-list">
            @foreach ($questions as $question)
            <details class="faq-item" name="faq">
                <summary>
                    <span>{{ $question[0] }}</span>
                    <x-icon name="chevron-down" class="faq-chevron"/>
                </summary>
                <p class="faq-answer">
                    {{ $question[1] }}
                    @isset($question[2])<a href="{{ $question[2][0] }}">{{ $question[2][1] }}</a>@endisset
                </p>
            </details>
            @endforeach
        </div>
    </div>
</section>
