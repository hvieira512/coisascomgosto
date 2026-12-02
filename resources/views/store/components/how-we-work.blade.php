{{-- How an order goes, from the first question to the piece in hand. Every line is a fact from /terms
     or the family; the FAQ below holds the details. --}}
<section class="container store-band" id="como-trabalhamos" aria-labelledby="h-como-trabalhamos">
    <div class="card how-we-work">
        <p class="eyebrow eyebrow-accent">Comprar com confiança</p>
        <h2 class="store-heading mb-4" id="h-como-trabalhamos">Como trabalhamos consigo</h2>

        <ol class="list-unstyled how-steps">
            @foreach ([
                ['message-circle', 'Pergunta', 'Por WhatsApp, e-mail ou numa feira. Sem compromisso.'],
                ['clock', 'Respondemos', 'Em um ou dois dias, com o preço e o prazo.'],
                ['file-check', 'Combinamos', 'Tudo por escrito. Nas peças por encomenda, um sinal antes de começar.'],
                ['brush', 'Fazemos à mão', 'Na oficina, em Viana do Castelo, no prazo combinado.'],
                ['package-check', 'Entregamos', 'Em mão ou por CTT, com fatura-recibo.'],
            ] as [$icon, $title, $text])
            <li class="how-step">
                <span @class(['disc', 'how-step-disc', 'is-first' => $loop->first])><x-icon :name="$icon"/></span>
                <span class="how-step-text">
                    <span class="how-step-title">{{ $title }}</span>
                    <span class="how-step-sub">{{ $text }}</span>
                </span>
            </li>
            @endforeach
        </ol>

        <div class="how-we-work-foot">
            <span><x-icon name="shield-check"/>3 anos de garantia em todas as peças</span>
            <a href="https://www.livroreclamacoes.pt/" target="_blank" rel="noopener"><x-icon name="book-open"/>Livro de Reclamações eletrónico<span class="visually-hidden"> (abre noutra janela)</span></a>
            <a class="how-we-work-terms" href="{{ route('store.terms', absolute: false) }}">Encomendas e condições <x-icon name="arrow-right"/></a>
        </div>
    </div>
</section>
