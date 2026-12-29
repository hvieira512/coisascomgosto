@extends('layouts.store')

@section('page_title', 'Política de privacidade')
@section('description', 'Que dados a Coisas com Gosto trata, para quê, durante quanto tempo e como exercer os seus direitos.')

@php($email = $contact->email ?: 'coisascomgosto@hotmail.com')

@section('content')
<section class="section">
    <div class="container">
        <article class="legal-page prose measure-wide">
            <p class="eyebrow eyebrow-accent">Informação legal</p>
            <h1 class="store-heading">Política de privacidade</h1>
            <p class="fs-7 text-body-secondary mt-2">Atualizada a 2 de dezembro de 2026</p>

            <p class="lead-text-sm">
                Recolhemos o mínimo: este site não tem contas de cliente, formulários nem publicidade. Explicamos
                aqui o pouco que tratamos e porquê.
            </p>

            <h2 class="h3">Quem é responsável</h2>
            <p>
                O responsável pelo tratamento dos seus dados é
                {{ $contact->seller_name ? $contact->seller_name.', que vende as peças da CoisasComGosto®' : 'quem vende as peças da CoisasComGosto®' }}.
                Para qualquer questão sobre privacidade, escreva para
                <a href="mailto:{{ $email }}">{{ $email }}</a>.
            </p>

            <h2 class="h3">O que o site regista</h2>
            <p>
                Para sabermos que peças interessam mais, o site conta as visitas às páginas, as peças vistas e as
                pesquisas e filtros usados no catálogo. Essas contagens não guardam o seu endereço IP, o seu
                navegador nem nenhum cookie: não nos permitem saber quem é.
            </p>

            <h2 class="h3">Cookies e armazenamento no navegador</h2>
            <p>
                O site usa apenas cookies estritamente necessários: um cookie de sessão e um cookie de segurança
                (contra pedidos forjados), que desaparecem quando fecha o navegador. É a mesma sessão que mantém
                ligado quem gere a loja na área reservada. No seu navegador ficam ainda guardadas duas coisas que
                nunca nos são enviadas: a vista que escolheu no catálogo (grelha ou lista) e as peças já contadas
                nesta visita, para não as contarmos duas vezes.
            </p>
            <p>
                Não usamos cookies de publicidade nem de análise, e não carregamos nada de terceiros: letras,
                imagens e scripts vêm todos do nosso servidor. Por isso não lhe pedimos consentimento para cookies.
            </p>

            <h2 class="h3">Quando fala connosco ou encomenda</h2>
            <p>
                Quando nos escreve por WhatsApp, por e-mail ou por telefone, usamos o seu nome, o contacto, a
                morada de entrega e os pormenores da encomenda só para lhe responder, fazer e entregar a peça e
                passar a fatura. Fazemo-lo para cumprir a encomenda que nos pede e as obrigações fiscais
                (artigo 6.º, n.º 1, alíneas b) e c), do RGPD). Estes dados não ficam no site. O WhatsApp é um
                serviço da Meta, com a sua própria política de privacidade.
            </p>
            <p>
                Guardamos as conversas de uma encomenda enquanto forem precisas para ela e para a garantia de 3
                anos. As faturas são guardadas pelo prazo que a lei fiscal exige.
            </p>

            <h2 class="h3">Onde ficam os dados do site</h2>
            <p>
                O site está alojado na União Europeia, num servidor da netcup, na Alemanha. Todas as noites é feita
                uma cópia de segurança da base de dados e das fotografias, guardada 14 dias no servidor e copiada
                para o Backblaze B2, num centro de dados na União Europeia (Países Baixos). As cópias contêm o catálogo, as contagens anónimas e
                as contas de acesso de quem gere a loja, mas nenhum dado de clientes.
            </p>

            <h2 class="h3">Os seus direitos</h2>
            <p>
                Pode pedir-nos para aceder aos seus dados, corrigi-los ou apagá-los, limitar ou opor-se ao seu
                tratamento e recebê-los num formato que possa levar consigo. Escreva para
                <a href="mailto:{{ $email }}">{{ $email }}</a>; respondemos no prazo de um mês.
            </p>
            <p>
                Se achar que não tratámos bem os seus dados, pode apresentar queixa à Comissão Nacional de Proteção
                de Dados (<a href="https://www.cnpd.pt" target="_blank" rel="noopener">www.cnpd.pt</a>).
            </p>
        </article>
    </div>
</section>
@endsection
