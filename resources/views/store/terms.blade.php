@extends('layouts.store')

@section('page_title', 'Encomendas e condições')
@section('description', 'Como encomendar uma peça da Coisas com Gosto: pagamento, entrega, devoluções, garantia e resolução de litígios.')

@section('content')
<section class="section">
    <div class="container">
        <article class="legal-page prose measure-wide">
            <p class="eyebrow eyebrow-accent">Informação legal</p>
            <h1 class="store-heading">Encomendas e condições</h1>
            <p class="fs-7 text-body-secondary mt-2">Atualizado a 2 de dezembro de 2026</p>

            @php
                $seller = ($contact->seller_name ? $contact->seller_name.', trabalhador independente' : 'um trabalhador independente')
                    .($contact->seller_nif ? ' (NIF '.$contact->seller_nif.')' : '')
                    .($contact->address ? ', com atelier em '.$contact->address : '');
            @endphp
            <p class="lead-text-sm">
                As peças da CoisasComGosto® são feitas à mão e vendidas por {{ $seller }}.
                Aqui fica o que combinamos quando encomenda uma.
            </p>

            <h2 class="h3">Como encomendar</h2>
            <p>
                Fale connosco por WhatsApp, por e-mail ou num dos eventos onde estamos. Combinamos consigo a peça,
                as cores, o tamanho, o preço, o prazo e a forma de entrega. A encomenda fica feita quando os dois
                confirmamos esses pormenores por escrito, numa mensagem.
            </p>

            <h2 class="h3">Preços e prazos</h2>
            <p>
                Os preços são dados sob consulta, porque muitas peças são feitas à medida. O preço que lhe
                indicamos é o preço total da peça; os portes de envio, quando os há, são-lhe indicados à parte
                antes de confirmar. O prazo depende da peça e é combinado em cada encomenda.
            </p>

            <h2 class="h3">Pagamento</h2>
            <p>Aceitamos MB WAY, transferência bancária, numerário, referência Multibanco e cartão. Passamos fatura-recibo de cada venda.</p>

            <h2 class="h3">Entrega</h2>
            <ul>
                <li>Levantamento no atelier, em Viana do Castelo.</li>
                <li>Entrega em mão na zona de Viana do Castelo.</li>
                <li>Entrega em mão num evento onde estejamos.</li>
                <li>Envio por CTT ou transportadora para qualquer morada, com os portes orçamentados em cada encomenda.</li>
            </ul>

            <h2 class="h3" id="returns">Devoluções</h2>
            <p>
                <strong>Peças personalizadas ou feitas por encomenda</strong> (nas cores, no tamanho ou com os
                pormenores que escolheu) não podem ser devolvidas por desistência, como prevê o artigo 17.º do
                Decreto-Lei n.º 24/2014. Se tiverem um defeito, aplica-se a garantia, mais abaixo.
            </p>
            <p>
                <strong>Peças já feitas, compradas à distância</strong> (por mensagem, com envio ou entrega):
                tem 14 dias a contar da receção para desistir da compra, sem ter de dar uma razão. Basta dizer-nos
                por e-mail ou por mensagem. Devolva-nos a peça sem uso nos 14 dias seguintes; os portes da
                devolução ficam a seu cargo. Devolvemos-lhe o que pagou, incluindo os portes do envio inicial, no
                máximo 14 dias depois de recebermos a peça de volta, pelo mesmo meio de pagamento, salvo se
                combinarmos outro.
            </p>

            <h2 class="h3" id="warranty">Garantia</h2>
            <p>
                Todas as peças têm a garantia legal de conformidade de 3 anos (Decreto-Lei n.º 84/2021). Se uma
                peça tiver um defeito, fale connosco: pode pedir a reparação ou a substituição e, quando nenhuma
                for possível, a redução do preço ou a devolução do dinheiro.
            </p>

            <h2 class="h3">Livro de Reclamações</h2>
            <p>
                Pode deixar uma reclamação no
                <a href="https://www.livroreclamacoes.pt/" target="_blank" rel="noopener">Livro de Reclamações Eletrónico</a>.
            </p>

            <h2 class="h3" id="disputes">Resolução de litígios</h2>
            <p>
                Se não chegarmos a acordo, pode recorrer a uma entidade de resolução alternativa de litígios de
                consumo (Lei n.º 144/2015). A competente para Viana do Castelo é o
                <strong>CIAB – Centro de Informação, Mediação e Arbitragem de Consumo (Tribunal Arbitral de Consumo)</strong>:
                <a href="https://www.ciab.pt" target="_blank" rel="noopener">www.ciab.pt</a>.
                Em litígios até 5000 €, se o consumidor escolher a arbitragem, o vendedor fica obrigado a ela.
            </p>
            <p>
                Encontra mais informação no
                <a href="https://www.consumidor.gov.pt" target="_blank" rel="noopener">Portal do Consumidor</a>.
            </p>
        </article>
    </div>
</section>
@endsection
