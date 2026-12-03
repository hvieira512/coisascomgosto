<?php

/*
 * The seed catalogue, read from the workshop's Instagram and Facebook posts:
 * every piece, colour and description is one the posts show or name.
 *
 * products: name => [type, description, materials, [colour set => [[file, alt], ...]]].
 * A piece is offered in the colour sets it was photographed in, nothing more.
 */
return [
    'materials' => ['Madeira', 'Tecido', 'Pasta de modelar'],

    'colors' => [
        'Branco' => '#F5F3EF', 'Preto' => '#1B1A18', 'Dourado' => '#C9A227', 'Prateado' => '#C9CBD1',
        'Cinzento' => '#7C8088', 'Vermelho' => '#B3282D', 'Azul' => '#2C6FB8', 'Azul-marinho' => '#1F2A44',
        'Rosa' => '#D4788F', 'Verde' => '#3F8A4F', 'Amarelo' => '#E8B92F', 'Fúcsia' => '#C2185B',
        'Natural' => '#D8B98E',
    ],

    'collections' => [
        'Filigrana' => 'O coração e as volutas da filigrana de Viana, desenhados ponto a ponto a dourado ou a prateado.',
        'Bordados' => 'Os corações e as ramagens dos bordados de Viana, a vermelho, azul e branco, passados para a madeira.',
        'Trajes' => 'As flores dos riscos das barras das saias dos nossos trajes, alguns deles riscados pela mãe da Sandra.',
    ],

    // name => [colours in order, collections]. Named once and shared between pieces.
    'color_sets' => [
        'Branco e Dourado' => [['Branco', 'Dourado'], ['Filigrana']],
        'Preto e Dourado' => [['Preto', 'Dourado'], ['Filigrana']],
        'Preto e Prateado' => [['Preto', 'Prateado'], ['Filigrana']],
        'Branco e Prateado' => [['Branco', 'Prateado'], ['Filigrana']],
        'Cinzento e Prateado' => [['Cinzento', 'Prateado'], ['Filigrana']],
        'Vermelho e Dourado' => [['Vermelho', 'Dourado'], ['Filigrana']],
        'Azul-marinho e Dourado' => [['Azul-marinho', 'Dourado'], ['Filigrana']],
        'Branco e Rosa' => [['Branco', 'Rosa'], ['Filigrana', 'Bordados']],
        'Azul e Branco' => [['Azul', 'Branco'], ['Filigrana', 'Bordados']],
        'Vermelho e Branco' => [['Vermelho', 'Branco'], ['Bordados']],
        'Branco, Vermelho e Azul' => [['Branco', 'Vermelho', 'Azul'], ['Bordados']],
        'Preto, Branco e Vermelho' => [['Preto', 'Branco', 'Vermelho'], ['Bordados', 'Trajes']],
        'Preto, Branco e Azul' => [['Preto', 'Branco', 'Azul'], ['Bordados', 'Trajes']],
        'Preto Floral' => [['Preto', 'Vermelho', 'Verde', 'Amarelo'], ['Trajes']],
        'Fúcsia e Branco' => [['Fúcsia', 'Branco'], ['Filigrana']],
        'Rosa e Branco' => [['Rosa', 'Branco'], ['Filigrana']],
        'Natural e Dourado' => [['Natural', 'Dourado'], ['Filigrana']],
        'Preto e Branco' => [['Preto', 'Branco'], ['Filigrana']],
        'Verde e Branco' => [['Verde', 'Branco'], ['Filigrana']],
        'Verde e Dourado' => [['Verde', 'Dourado'], ['Filigrana']],
        'Azul e Prateado' => [['Azul-marinho', 'Prateado'], ['Filigrana']],
        'Azul-marinho e Branco' => [['Azul-marinho', 'Branco'], ['Filigrana']],
        'Rosa e Prateado' => [['Rosa', 'Prateado'], ['Filigrana']],
        'Dourado e Vermelho' => [['Dourado', 'Vermelho'], []],
        'Dourado e Azul' => [['Dourado', 'Azul'], []],
        'Dourado e Verde' => [['Dourado', 'Verde'], []],
    ],

    // name => [Lucide icon, description]
    'types' => [
        'Caixa' => ['box', 'Caixas de madeira pintadas à mão, para guardar joias, bijutaria ou recordações.'],
        'Moldura' => ['image', 'Molduras de fotografia pintadas à mão, com a filigrana ou os bordados à volta da janela.'],
        'Coração de Viana' => ['heart', 'O coração de Viana recortado em madeira, com um nome ou uma figura em traje.'],
        'Bastidor' => ['flower-2', 'O bastidor de bordar com o tecido pintado à mão: um nome, uma frase ou o coração de Viana.'],
        'Estrela' => ['star', 'Estrelas de madeira para pendurar no pinheirinho, com a filigrana pintada e, se quiser, um nome.'],
        'Presépio' => ['gift', 'O presépio minhoto: Manel e Maria em traje, modelados à mão.'],
        'Oratório' => ['house', 'Oratórios inteiramente feitos à mão, com a imagem modelada lá dentro.'],
        'Quadro' => ['palette', 'Quadros pintados à mão sobre madeira.'],
        'Íman' => ['magnet', 'Ímanes em forma de coração de Viana, em várias cores.'],
        'Tabuleiro' => ['layers', 'Tabuleiros de madeira com pegas, pintados à mão.'],
        'Porta-velas' => ['circle-dot', 'Porta-velas de madeira pintados à mão, para uma vela pequena.'],
        'Fita de Curso' => ['bookmark', 'Fitas de curso pintadas à mão, com o coração de Viana e os bordados.'],
        'Escova' => ['brush', 'Escovas de cabelo com as costas pintadas à mão.'],
        'Abre-cápsulas' => ['bottle-wine', 'Abre-cápsulas de madeira com a filigrana pintada.'],
    ],

    'products' => [
        'Caixa Lenço Regional' => ['Caixa', 'Caixa com as rosas do lenço regional numa janela em coração, na tampa, e a filigrana pintada à volta.', ['Madeira', 'Tecido'], [
            'Cinzento e Prateado' => [
                ['seed/caixa-lenco-cinzento-1.jpg', 'Caixa quadrada cinzenta com o lenço regional na tampa e filigrana prateada'],
                ['seed/caixa-lenco-cinzento-2.jpg', 'A mesma caixa aberta, com quatro divisórias e o lenço por dentro da tampa'],
            ],
            'Branco e Dourado' => [
                ['seed/caixa-lenco-branco-dourado.jpg', 'Caixa branca de fecho dourado, com rosas na tampa'],
            ],
            'Branco e Prateado' => [
                ['seed/caixa-lenco-branco-prateado.jpg', 'Caixa branca com rosas na tampa e filigrana prateada'],
            ],
            'Preto e Dourado' => [['seed/caixa-lenco-preto-dourado.jpg', 'Caixa preta com rosas na tampa e filigrana dourada']],
            'Preto e Prateado' => [
                ['seed/caixa-lenco-preto-prateado-2.jpg', 'Caixa preta com rosas vermelhas na tampa e filigrana prateada'],
            ],
            'Branco e Rosa' => [['seed/caixa-lenco-branco-rosa.jpg', 'Caixa quadrada branca com o lenço regional na tampa e filigrana cor-de-rosa']],
            'Azul e Branco' => [['seed/caixa-lenco-azul-branco.jpg', 'Caixa branca com o lenço azul e vermelho na tampa e filigrana azul']],
        ]],
        'Guarda-joias' => ['Caixa', 'Guarda-joias pintado à mão, com várias divisões por dentro: com os corações de filigrana a dourado, ou com os bordados a três cores, vermelho, azul e branco.', ['Madeira'], [
            'Branco e Dourado' => [
                ['seed/guarda-joias-dourado-1.jpg', 'Guarda-joias branco com dois corações de filigrana dourados na tampa'],
                ['seed/guarda-joias-dourado-2.jpg', 'O guarda-joias aberto, com um tabuleiro de divisões por cima de outras'],
            ],
            'Branco, Vermelho e Azul' => [
                ['seed/guarda-joias-bordado-1.jpg', 'Guarda-joias branco com corações e ramagens a vermelho e azul'],
                ['seed/guarda-joias-bordado-2.jpg', 'O guarda-joias aberto, com três divisórias e ramagens por dentro da tampa'],
            ],
        ]],
        'Caixa Redonda' => ['Caixa', 'Guarda-joias redondo, em vários tamanhos, com o coração de Viana na tampa: em filigrana ou rendado como os bordados.', ['Madeira'], [
            'Preto e Prateado' => [
                ['seed/caixa-redonda-preto-prateado.jpg', 'Caixa redonda preta com coração de filigrana prateado'],
            ],
            'Vermelho e Branco' => [['seed/caixa-redonda-vermelho-branco.jpg', 'Duas caixas redondas vermelhas com coração de filigrana branco']],
            'Rosa e Branco' => [['seed/caixa-redonda-rosa-branco.jpg', 'Caixa redonda cor-de-rosa com coração de filigrana branco']],
            'Preto e Dourado' => [
                ['seed/caixa-redonda-preto-dourado-2.jpg', 'Caixa redonda preta com coração de filigrana dourado'],
            ],
            'Branco e Dourado' => [
                ['seed/caixas-redondas-branco-dourado.jpg', 'Quatro caixas redondas brancas, de vários tamanhos, com corações de filigrana dourados'],
                ['caixa-redonda-dourado.jpg', 'Caixa redonda branca com coração de filigrana dourado'],
            ],
            'Azul e Branco' => [
                ['seed/caixas-redondas-azul-branco.jpg', 'Três caixas redondas brancas, de vários tamanhos, com corações de filigrana azuis'],
            ],
            'Branco e Rosa' => [['seed/caixa-redonda-branco-rosa.jpg', 'Duas caixas redondas brancas com coração de filigrana cor-de-rosa']],
            'Preto Floral' => [['seed/caixa-redonda-floral.jpg', 'Caixa redonda preta com uma flor laranja e ramagens verdes, peça única']],
            'Preto, Branco e Azul' => [['seed/caixa-redonda-trajes-azul.jpg', 'Duas caixas redondas pretas com coração rendado branco, uma de base azul às riscas']],
            'Preto, Branco e Vermelho' => [['seed/caixa-redonda-bordada.jpg', 'Caixa redonda preta com coração rendado branco e base vermelha, nas mãos']],
        ]],
        'Guarda-joias Rectangular Trajes' => ['Caixa', 'Guarda-joias rectangular decorado com os motivos da barra da saia do traje regional vermelho: tampa preta com um coração rendado a branco, base vermelha às riscas.', ['Madeira'], [
            'Preto, Branco e Vermelho' => [['seed/caixa-bordado-preto-vermelho.jpg', 'Guarda-joias de tampa preta com coração rendado branco e base vermelha às riscas']],
        ]],
        'Caixa Coração' => ['Caixa', 'Caixa em forma de coração, com a tampa pintada à mão: o coração de filigrana, ou um coração rendado como os bordados. Juntas, quatro fazem um trevo.', ['Madeira'], [
            'Azul e Branco' => [['seed/caixa-coracao-azul-branco.jpg', 'Caixa branca em forma de coração com o coração de filigrana a azul']],
            'Preto, Branco e Vermelho' => [['seed/caixa-coracao-bordada.jpg', 'Caixa coração de tampa preta com coração rendado branco e base vermelha']],
            'Branco e Dourado' => [['seed/caixa-coracao-branco-dourado.jpg', 'Quatro caixas coração brancas com corações rendados a dourado, juntas em trevo']],
            'Vermelho e Dourado' => [['caixa-coracao-vermelho.jpg', 'Caixa vermelha em forma de coração com filigrana dourada']],
        ]],
        'Caixinha Bordada com Nome' => ['Caixa', 'Caixinha branca com os bordados em cor-de-rosa: um coração rendado ao centro e o nome de quem a recebe.', ['Madeira'], [
            'Branco e Rosa' => [
                ['seed/caixinha-bordada-nome-1.jpg', 'Caixinha branca com coração bordado cor-de-rosa e o nome Mafalda'],
            ],
        ]],
        'Caixa de Chá' => ['Caixa', 'Caixa branca com a filigrana a dourado e oito divisões no interior: serve para chá, como guarda-joias ou para o que quiser guardar.', ['Madeira'], [
            'Branco e Dourado' => [
                ['seed/caixa-cha-1.jpg', 'Caixa branca com filigrana dourada, fechada'],
                ['seed/caixa-cha-2.jpg', 'A caixa aberta, com oito divisões e rosas pintadas por dentro da tampa'],
            ],
        ]],
        'Caixa Quadrada Baixa Bordada' => ['Caixa', 'Caixa quadrada, baixinha, decorada com os bordados a três cores: um trevo de corações rendados ao centro e as ramagens a vermelho e azul.', ['Madeira'], [
            'Branco, Vermelho e Azul' => [['seed/caixa-quadrada-baixa-bordada.jpg', 'Tampa branca com um trevo de corações rendados e ramagens a vermelho e azul']],
            'Preto, Branco e Vermelho' => [['seed/caixa-quadrada-baixa-preto.jpg', 'Caixa quadrada baixa de tampa preta com um trevo de corações rendados a branco e base vermelha']],
        ]],
        'Caixa Pequena Quadrada' => ['Caixa', 'Caixa pequena e quadrada, com o coração de Viana a prateado em relevo na tampa.', ['Madeira'], [
            'Branco e Prateado' => [['seed/caixa-pequena-branco-prateado.jpg', 'Caixa pequena branca com coração de filigrana prateado']],
            'Cinzento e Prateado' => [['seed/caixa-pequena-cinzento-prateado.jpg', 'Caixa pequena cinzenta com coração de filigrana prateado']],
        ]],
        'Caixa para a Vela de Batismo' => ['Caixa', 'Caixa comprida para guardar a vela do batismo, com "A Vela do Meu Batismo" escrito à mão; faz conjunto com uma moldura com o nome do bebé.', ['Madeira'], [
            'Branco e Prateado' => [['seed/caixa-vela-batismo.jpg', 'Conjunto de batizado: moldura branca com o nome Noah e caixa para a vela, a prateado']],
        ]],
        'Caixa Rectangular Bordada' => ['Caixa', 'Caixa rectangular branca com os bordados regionais pintados a dourado: um cesto de flores rendado e as ramagens à volta.', ['Madeira'], [
            'Branco e Dourado' => [['seed/caixa-rectangular-bordada-dourado.jpg', 'Caixa rectangular branca com um cesto de flores bordado a dourado']],
        ]],
        'Caixa para Garrafa' => ['Caixa', 'Caixa alta para uma garrafa de vinho, com pega de corda e o coração de filigrana pintado à mão.', ['Madeira'], [
            'Preto e Dourado' => [['seed/caixa-garrafa-preto-dourado.jpg', 'Duas caixas pretas para garrafas, com pega de corda e filigrana dourada']],
        ]],
        'Mini Caixinha' => ['Caixa', 'Uma caixinha pequena com o coração de filigrana na tampa; faz conjunto com a mini moldura.', ['Madeira'], [
            'Rosa e Prateado' => [['seed/mini-caixinha-rosa.jpg', 'Mini caixinha cor-de-rosa com coração de filigrana prateado']],
        ]],
        'Caixa para Lenços de Papel' => ['Caixa', 'Caixa para lenços de papel, branca, com o coração de filigrana e as ramagens a azul.', ['Madeira'], [
            'Azul e Branco' => [['seed/caixa-lencos-papel-azul.jpg', 'Caixa branca para lenços de papel com filigrana azul']],
        ]],
        'Caixa para Baralhos' => ['Caixa', 'Caixinha para guardar dois baralhos de cartas, com o coração de filigrana, os naipes e um "Boa Sorte" pintados na tampa.', ['Madeira'], [
            'Preto e Dourado' => [['seed/caixa-baralhos.jpg', 'Caixa preta com coração de filigrana, naipes e Boa Sorte a dourado']],
        ]],
        'Caixa Alta Trajes' => ['Caixa', 'Caixas altas pretas, decoradas com as flores dos riscos das barras das saias dos trajes.', ['Madeira'], [
            'Preto Floral' => [['seed/caixa-alta-trajes-preto.jpg', 'Três caixas altas pretas com flores coloridas pintadas']],
        ]],
        'Moldura Filigrana' => ['Moldura', 'Moldura de fotografia com o coração de filigrana e as volutas a subir pela madeira.', ['Madeira'], [
            'Preto e Dourado' => [['seed/moldura-preto-dourado.jpg', 'Moldura preta com coração de filigrana dourado']],
            'Branco e Dourado' => [['seed/moldura-filigrana-branco-dourado.jpg', 'Moldura branca com coração de filigrana dourado, para as Bodas de Ouro de Manuela e João']],
            'Branco e Prateado' => [
                ['seed/moldura-filigrana-branco-prateado.jpg', 'Duas molduras brancas com coração de filigrana prateado'],
            ],
            'Azul e Branco' => [['seed/moldura-filigrana-azul.jpg', 'Moldura branca com coração de filigrana azul, com uma caixa e uma caixa redonda a condizer']],
            'Fúcsia e Branco' => [['seed/moldura-filigrana-fucsia.jpg', 'Moldura fúcsia com coração de filigrana branco']],
            'Vermelho e Branco' => [['seed/moldura-filigrana-vermelho-branco.jpg', 'Moldura vermelha com coração de filigrana branco']],
        ]],
        'Moldura Oval' => ['Moldura', 'Moldura de janela oval, com a filigrana a envolver a fotografia.', ['Madeira'], [
            'Preto e Dourado' => [['moldura-preto-dourado.jpg', 'Moldura preta com janela oval e filigrana dourada']],
            'Branco e Rosa' => [['moldura-rosa.jpg', 'Moldura branca de janela oval com filigrana rosa']],
            'Rosa e Branco' => [['seed/moldura-oval-rosa-branco.jpg', 'Moldura cor-de-rosa de janela oval com filigrana branca']],
        ]],
        'Mini Moldura' => ['Moldura', 'Uma moldura pequenina, com as ramagens da filigrana à volta da fotografia; faz conjunto com a mini caixinha.', ['Madeira'], [
            'Rosa e Prateado' => [['seed/mini-moldura-rosa.jpg', 'Mini moldura cor-de-rosa com ramagens prateadas']],
        ]],
        'Moldura Senhora d\'Agonia' => ['Moldura', 'Devoção no coração: moldura branca com a filigrana a dourado e, ao lado da fotografia, a Nossa Senhora da Agonia modelada à mão.', ['Madeira', 'Pasta de modelar'], [
            'Branco e Dourado' => [['seed/moldura-senhora-agonia.jpg', 'Moldura branca com filigrana dourada e a Senhora da Agonia ao lado da fotografia']],
        ]],
        'Moldura Mealheiro' => ['Moldura', 'Moldura e mealheiro num só: uma caixa com a fotografia à frente, a ranhura para as moedas em cima e o coração de Viana pintado ao lado.', ['Madeira'], [
            'Rosa e Branco' => [['seed/moldura-mealheiro-rosa.jpg', 'Moldura mealheiro cor-de-rosa com coração de filigrana branco e a ranhura em cima']],
            'Branco e Prateado' => [['seed/moldura-mealheiro-prateado.jpg', 'Moldura mealheiro branca com coração de filigrana prateado']],
        ]],
        'Moldura para Três Fotografias' => ['Moldura', 'Moldura para três fotografias, decorada com os motivos dos bordados em prateado.', ['Madeira'], [
            'Preto e Prateado' => [['seed/moldura-tres-fotos.jpg', 'Moldura preta para três fotografias com ramagens prateadas']],
        ]],
        'Moldura Manel e Maria' => ['Moldura', 'Moldura pintada à mão com o Manel e a Maria em traje, modelados à mão: ao canto, sobre um coração, ou ao centro, com o Menino.', ['Madeira', 'Pasta de modelar'], [
            'Vermelho e Branco' => [['seed/moldura-manel-maria-vermelho.jpg', 'Moldura vermelha com o Manel e a Maria em traje sobre um coração branco']],
            'Branco e Dourado' => [['seed/moldura-manel-maria-branco-dourado.jpg', 'Moldura branca com ramagens douradas e o Manel e a Maria com o Menino ao centro']],
        ]],
        'Presépio Minhoto' => ['Presépio', 'O Manel e a Maria em traje, com o Menino, sobre um coração de Viana em filigrana dourada. Com o traje em vermelho, azul ou verde.', ['Madeira', 'Pasta de modelar'], [
            'Dourado e Vermelho' => [
                ['seed/presepio-vermelho.jpg', 'Presépio minhoto com a Maria de lenço vermelho sobre um coração dourado'],
                ['manel-e-maria.jpg', 'O Manel e a Maria em traje sobre um coração dourado'],
            ],
            'Dourado e Azul' => [['seed/presepio-azul.jpg', 'Presépio minhoto com a Maria de lenço azul sobre um coração dourado']],
            'Dourado e Verde' => [['seed/presepio-verde.jpg', 'Presépio minhoto com a Maria de lenço verde sobre um coração dourado']],
        ]],
        'Presépio Porta-velas' => ['Presépio', 'O presépio minhoto num suporte para velas: um coração branco com a filigrana a dourado, o Manel, a Maria e o Menino, e o lugar para uma vela pequena.', ['Madeira', 'Pasta de modelar'], [
            'Branco e Dourado' => [['seed/presepio-porta-velas.jpg', 'Coração branco e dourado com o presépio minhoto e uma vela acesa']],
        ]],
        'Estrela com Nome' => ['Estrela', 'Estrela de madeira para pendurar no pinheirinho, com as volutas da filigrana a dourado e o nome de quem a recebe.', ['Madeira'], [
            'Branco e Dourado' => [
                ['seed/estrela-nome.jpg', 'Estrela branca com Avô escrito a dourado, na mão'],
            ],
        ]],
        'Presépio no Coração' => ['Presépio', 'O presépio desenhado a dourado num coração de Viana branco com 14 cm de altura, com fio para pendurar.', ['Madeira'], [
            'Branco e Dourado' => [['seed/presepio-coracao-pintado.jpg', 'Coração de Viana branco com o presépio desenhado a dourado']],
        ]],
        'Presépio Coração de Pé' => ['Presépio', 'Edição limitada: o Manel, a Maria e o Menino em traje, diante de um coração de Viana de pé, branco com a filigrana a dourado.', ['Madeira', 'Pasta de modelar'], [
            'Branco e Dourado' => [['seed/presepio-coracao-de-pe.jpg', 'Presépio minhoto diante de um coração de Viana de pé, branco e dourado']],
        ]],
        'Presépio Três Corações' => ['Presépio', 'Três corações de Viana em filigrana dourada, de pé sobre uma base redonda branca com as ramagens pintadas à mão.', ['Madeira'], [
            'Branco e Dourado' => [['seed/presepio-tres-coracoes.jpg', 'Três corações de filigrana dourada de pé sobre uma base redonda branca']],
        ]],
        'Presépio no Bastidor' => ['Presépio', 'O presépio desenhado à mão no tecido de um bastidor, grande, com 14 cm de diâmetro, ou pequenino, com 9 cm, que cabe na palma da mão. Com um laço para o pinheirinho.', ['Madeira', 'Tecido'], [
            'Branco e Dourado' => [
                ['seed/presepio-bastidor-dourado-1.jpg', 'Bastidor branco com o presépio desenhado a dourado e um laço vermelho'],
            ],
            'Vermelho e Branco' => [['seed/presepio-bastidor-vermelho.jpg', 'Bastidor vermelho com o presépio desenhado a branco']],
            'Azul-marinho e Dourado' => [['seed/presepio-bastidor-azul-dourado.jpg', 'Bastidor azul-marinho com o presépio desenhado a dourado e um laço vermelho']],
            'Azul-marinho e Branco' => [['seed/presepio-bastidor-azul.jpg', 'Mini bastidor azul-marinho com o presépio desenhado a branco e um laço vermelho']],
        ]],
        'Presépio de Pendurar' => ['Presépio', 'O Manel e a Maria dentro de um coração de Viana com a filigrana a dourado, com fio para pendurar.', ['Madeira', 'Pasta de modelar'], [
            'Branco e Dourado' => [['seed/presepio-pendurar.jpg', 'Coração branco e dourado de pendurar com o Manel e a Maria']],
        ]],
        'Oratório da Senhora d\'Agonia' => ['Oratório', 'Oratório da Nossa Senhora d\'Agonia, inteiramente feito à mão, com muitas horas de amor e dedicação: a imagem diante da cruz, do mar e dos barcos.', ['Madeira', 'Pasta de modelar'], [
            'Branco e Dourado' => [
                ['seed/oratorio-agonia-1.jpg', 'Oratório branco e dourado, fechado'],
                ['seed/oratorio-agonia-2.jpg', 'O oratório aberto, com a Senhora d\'Agonia diante da cruz e do mar'],
            ],
        ]],
        'Quadro Senhora d\'Agonia' => ['Quadro', 'A Nossa Senhora d\'Agonia pintada à mão, com "Rogai por nós" escrito a dourado.', ['Madeira'], [
            'Preto e Dourado' => [['seed/quadro-agonia.jpg', 'Quadro preto com a Senhora d\'Agonia pintada e letras douradas']],
        ]],
        'Coração de Pendurar com Nome' => ['Coração de Viana', 'Coração de Viana para pendurar, personalizado: escolha o nome e nós escrevemo-lo à mão, entre a filigrana. Também na árvore de Natal.', ['Madeira'], [
            'Vermelho e Dourado' => [
                ['seed/coracao-nome-vermelho-1.jpg', 'Coração de pendurar vermelho com o nome Afonso a dourado'],
            ],
            'Branco e Dourado' => [
                ['seed/coracao-nome-avo-1.jpg', 'Coração de pendurar branco com Avó Elisabete escrito a dourado, na árvore'],
            ],
            'Rosa e Branco' => [
                ['seed/coracao-nome-rosa-1.jpg', 'Coração de pendurar cor-de-rosa com o nome Leonor a branco'],
            ],
            'Azul e Branco' => [['seed/coracao-nome-azul-branco.jpg', 'Coração de pendurar azul com o nome Artur a branco']],
            'Branco e Prateado' => [
                ['seed/coracao-nome-prateado-1.jpg', 'Coração de pendurar branco com o nome Lucas a prateado'],
            ],
            'Preto e Dourado' => [['seed/coracao-nome-preto-dourado.jpg', 'Coração de pendurar preto com o nome Isabel a dourado, no pinheiro']],
        ]],
        'Senhora d\'Agonia no Coração' => ['Coração de Viana', 'Devoção no coração: a Nossa Senhora da Agonia modelada à mão, sobre um coração de Viana branco com a filigrana a dourado.', ['Madeira', 'Pasta de modelar'], [
            'Branco e Dourado' => [
                ['seed/senhora-agonia-coracao-1.jpg', 'A Senhora da Agonia modelada sobre um coração branco e dourado'],
                ['seed/senhora-agonia-coracao-2.jpg', 'A Senhora da Agonia sobre o coração, diante da capela'],
            ],
            'Azul e Branco' => [['seed/senhora-agonia-coracao-azul.jpg', 'A Senhora da Agonia sobre um coração branco com a filigrana a azul']],
        ]],
        'Coração com Figura' => ['Coração de Viana', 'Coração de Viana de pé, com uma figura em traje modelada à mão e uma palavra escrita a dourado.', ['Madeira', 'Pasta de modelar'], [
            'Branco e Dourado' => [['coracao-mesa-figura.jpg', 'Coração de pé com uma figura em traje minhoto']],
        ]],
        'Mini Bastidor Minhoto' => ['Bastidor', 'O bastidor minhoto em pequenino, com 9 cm de diâmetro: o coração de Viana pintado à mão sobre o tecido, para pendurar no pinheirinho.', ['Madeira', 'Tecido'], [
            'Vermelho e Branco' => [
                ['seed/mini-bastidor-vermelho-1.jpg', 'Mini bastidor vermelho com o coração de Viana a branco'],
            ],
            'Preto e Branco' => [['seed/mini-bastidor-preto-branco.jpg', 'Mini bastidor preto com o coração de Viana a branco']],
            'Vermelho e Dourado' => [['seed/mini-bastidor-vermelho-dourado.jpg', 'Bastidores vermelhos de 14 e 9 cm com o coração de Viana a dourado']],
            'Preto e Dourado' => [['seed/mini-bastidor-preto-dourado.jpg', 'Mini bastidor preto com o coração de Viana a dourado']],
            'Azul-marinho e Dourado' => [['seed/mini-bastidor-azul-marinho.jpg', 'Mini bastidor azul-marinho com o coração de Viana a dourado, no pinheiro']],
            'Branco e Dourado' => [['seed/mini-bastidor-dourado.jpg', 'Mini bastidor branco com o coração de Viana a dourado']],
            'Rosa e Branco' => [['seed/mini-bastidor-rosa.jpg', 'Mini bastidor na mão, com coração de filigrana cor-de-rosa']],
            'Verde e Branco' => [['seed/mini-bastidor-verde-branco.jpg', 'Mini bastidor verde com o coração de Viana a branco, no pinheiro']],
            'Verde e Dourado' => [['seed/mini-bastidor-verde-dourado.jpg', 'Dois mini bastidores verdes com o coração de Viana a dourado']],
            'Azul e Prateado' => [['seed/mini-bastidor-azul-prateado.jpg', 'Mini bastidor azul com o coração de Viana a prateado, na mão']],
        ]],
        'Bastidor com Nome' => ['Bastidor', 'Mini bastidor minhoto personalizado: escolha o nome ou uma pequena frase, e nós escrevemo-lo à mão entre as volutas.', ['Madeira', 'Tecido'], [
            'Branco e Dourado' => [
                ['seed/bastidor-nome-par.jpg', 'Dois bastidores brancos com os nomes Rodrigo e Tomás a dourado'],
            ],
            'Azul e Branco' => [['bastidor-azul-nome.jpg', 'Bastidor com coração azul e um nome']],
            'Verde e Branco' => [['seed/bastidor-nome-verde.jpg', 'Quatro mini bastidores verdes com nomes a branco, no pinheiro']],
            'Branco e Prateado' => [['bastidor-nome.jpg', 'Bastidor com um nome ao centro entre ramagens prateadas']],
        ]],
        'Bastidor Viana é Amor' => ['Bastidor', 'Bastidor com "Viana é Amor" escrito à mão ao centro e as volutas da filigrana à volta.', ['Madeira', 'Tecido'], [
            'Branco e Dourado' => [['seed/bastidor-viana-amor.jpg', 'Bastidor branco com Viana é Amor escrito a dourado']],
        ]],
        'Coração de Viana Personalizado' => ['Bastidor', 'Bastidor personalizado para a oferta do Domingo de Ramos: o coração de Viana a dourado, um nome escrito à mão e um raminho de flores secas.', ['Madeira', 'Tecido'], [
            'Branco e Dourado' => [['seed/bastidor-flores-madrinha.jpg', 'Bastidor branco com Madrinha escrito a dourado, coração de Viana e flores secas cor-de-rosa']],
        ]],
        'Bastidor Minhoto' => ['Bastidor', 'O bastidor minhoto com 14 cm de diâmetro, para pôr no pinheirinho ou numa parede: o coração de Viana ou um "Feliz Natal" pintados à mão.', ['Madeira', 'Tecido'], [
            'Branco e Dourado' => [['seed/bastidor-minhoto-dourado.jpg', 'Dois bastidores brancos a dourado, um com Feliz Natal e outro com o coração de Viana']],
            'Branco e Prateado' => [['seed/bastidor-minhoto-prateado.jpg', 'Dois bastidores brancos a prateado, um com o coração de Viana e outro com Feliz Natal']],
        ]],
        'Fita de Curso' => ['Fita de Curso', 'Fita de curso pintada à mão sobre o cetim: o coração de Viana ou um coração rendado, com as ramagens dos bordados.', ['Tecido'], [
            'Vermelho e Branco' => [
                ['seed/fita-curso-1.jpg', 'Fita de curso vermelha com o coração de Viana pintado a branco'],
            ],
        ]],
        'Escova de Cabelo' => ['Escova', 'Escova de cabelo com as costas pintadas à mão: a filigrana, os bordados ou as flores dos trajes, em muitas cores.', ['Madeira'], [
            'Preto e Prateado' => [['seed/escovas-cores.jpg', 'Escovas de cabelo pintadas em várias cores']],
            'Preto Floral' => [['seed/escova-trajes-preto.jpg', 'Escovas de cabelo pretas com flores pintadas']],
            'Azul e Branco' => [['seed/escova-azul-branco.jpg', 'Escova de cabelo azul com coração de filigrana branco']],
            'Branco, Vermelho e Azul' => [['seed/escovas-bordados.jpg', 'Duas escovas brancas com os bordados a vermelho e azul']],
        ]],
        'Íman Coração Viana é Amor' => ['Íman', 'Íman em forma de coração de Viana, pintado à mão: com "Viana é Amor" escrito entre a filigrana, ou com os motivos dos trajes.', ['Madeira'], [
            'Vermelho e Dourado' => [
                ['seed/imanes-coracao-2.jpg', 'Doze ímanes em coração de Viana, em várias cores'],
            ],
            'Preto, Branco e Vermelho' => [['seed/iman-trajes.jpg', 'Íman em coração com os motivos do traje: preto em cima e riscas vermelhas e brancas em baixo']],
        ]],
        'Abre-cápsulas Filigrana' => ['Abre-cápsulas', 'Abre-cápsulas de madeira com as volutas da filigrana pintadas na pega.', ['Madeira'], [
            'Preto e Dourado' => [
                ['seed/abre-capsulas-preto-dourado.jpg', 'Abre-cápsulas preto com ramagens douradas'],
            ],
            'Natural e Dourado' => [['seed/abre-capsulas-natural-dourado.jpg', 'Abre-cápsulas em madeira natural com ramagens douradas']],
            'Preto e Prateado' => [['seed/abre-capsulas-preto-prateado.jpg', 'Abre-cápsulas preto com ramagens prateadas']],
        ]],
        'Tabuleiro Filigrana' => ['Tabuleiro', 'Tabuleiro com pegas recortadas, com os corações de filigrana a dourado ao centro e as volutas a encher o fundo.', ['Madeira'], [
            'Preto e Dourado' => [['seed/bandeja-preto-dourado.jpg', 'Tabuleiro preto com corações de filigrana dourados']],
        ]],
        'Porta-velas Coração' => ['Porta-velas', 'Porta-velas em forma de coração de Viana, com lugar para uma vela pequena e a filigrana à volta.', ['Madeira'], [
            'Preto e Prateado' => [['seed/porta-velas-coracao-preto.jpg', 'Porta-velas preto em coração com filigrana prateada e uma vela']],
            'Branco e Dourado' => [['seed/porta-velas-coracao-dourado.jpg', 'Porta-velas branco em coração com filigrana dourada e uma vela vermelha, no pinheiro']],
        ]],
    ],

    // The Romaria d'Agonia fair, year => [first day, last day, photographs in
    // order]. There was no fair in 2020. Files are in static/img/events/seed;
    // the "fb" ones are from the Facebook page, before the Instagram began.
    'romaria' => [
        2013 => ['2013-08-10', '2013-08-15', [
            '2013-08-12_fb501636906581924',
        ]],
        2014 => ['2014-08-12', '2014-08-13', [
            '2014-08-12_fb688980494514230', '2014-08-13_fb689364994475780',
        ]],
        2015 => ['2015-08-18', '2015-08-18', [
            '2015-08-18_fb885312918214319',
        ]],
        2016 => ['2016-08-07', '2016-08-21', [
            '2016-08-07_fb1085149648230644', '2016-08-10_fb1087534231325519', '2016-08-13_fb1090033341075608',
            '2016-08-14_fb1090782247667384', '2016-08-15_fb1091159427629666', '2016-08-15_fb1091201154292160',
            '2016-08-17_fb1092946750784267', '2016-08-19_fb1093981280680814', '2016-08-20_fb1095013963910879',
            '2016-08-21_fb1095018547243754',
        ]],
        2017 => ['2017-08-05', '2017-08-21', [
            '2017-07-31_fb1433946196684319', '2017-08-05_fb1438647809547491', '2017-08-07_fb1440182532727352',
            '2017-08-10_fb1443091869103085', '2017-08-11_fb1440185609393711', '2017-08-13_fb1440185952727010',
            '2017-08-15_fb1440187272726878', '2017-08-17_fb1444145435664395', '2017-08-19_fb1444147405664198',
            '2017-08-20_fb1440197286059210',
        ]],
        2018 => ['2018-08-05', '2018-08-20', [
            '2018-08-05_fb1811843165561285', '2018-08-08_fb1815677725177829', '2018-08-09_fb1818646101547658',
            '2018-08-10_fb1819096598169275', '2018-08-11_fb1815679691844299', '2018-08-14_fb1815681285177473',
            '2018-08-16_fb1815682508510684', '2018-08-18_fb1815685208510414', '2018-08-20_fb1815686831843585',
        ]],
        2019 => ['2019-08-21', '2019-08-21', [
            '2019-08-21_B1bf-_PpjmS_0',
        ]],
        2021 => ['2021-08-08', '2021-08-23', [
            '2021-08-08_CSU0AOlNUIC_0', '2021-08-09_CSXO8yUNPdd_0', '2021-08-09_CSXAQtltvWi_0',
            '2021-08-10_CSZwvIMNacj_0', '2021-08-11_CSckbpmLdYk_0', '2021-08-13_CShgNactYUQ_0',
            '2021-08-15_CSmiW0-t34-_0', '2021-08-16_CSpeFWKNd8a_0', '2021-08-16_CSo_S4BNEHI_0',
            '2021-08-19_CSwerpstMUh_0', '2021-08-20_CSzvi1sAlU__0', '2021-08-21_CS2LWbwNpEW_0',
            '2021-08-21_CS1S-1nt1L8_0', '2021-08-22_CS4yyDkN7mx_0', '2021-08-23_CS7Kx-ytc1V_0',
        ]],
        2022 => ['2022-08-02', '2022-08-22', [
            '2022-08-02_CgxcMKwtMAr_0', '2022-08-06_Cg7Jz67NozQ_0', '2022-08-07_Cg9498nN-qX_0',
            '2022-08-07_Cg9vcEvNXpT_0', '2022-08-08_ChANgfsNe-Z_0', '2022-08-09_ChCr02oNpSO_0',
            '2022-08-10_ChFkyJ3LP0x_0', '2022-08-12_ChKXs_CtNqn_0', '2022-08-13_ChNO1QwtExH_0',
            '2022-08-14_ChPcQLdtd0Q_0', '2022-08-14_ChPcQLdtd0Q_1', '2022-08-15_ChRojYWNKue_0',
            '2022-08-17_ChXRoPnNol8_0', '2022-08-18_ChZYrdoNs34_0', '2022-08-20_ChfbGVENAWb_0',
            '2022-08-20_ChenIJYNZlm_0', '2022-08-21_ChhNAIlt1bf_0', '2022-08-22_Chjtqzyt-uE_0',
        ]],
        2023 => ['2023-08-05', '2023-08-24', [
            '2023-08-05_CvkUPu3tAMA_0', '2023-08-06_CvnMpFPttIf_0', '2023-08-07_CvpjCxUtrmW_0',
            '2023-08-08_CvsrFE2N0bW_0', '2023-08-08_CvsFEaVNKm3_0', '2023-08-09_Cvu-N3itVUJ_0',
            '2023-08-10_Cvw5K8mtTvx_0', '2023-08-11_Cv0a8hANurC_0', '2023-08-13_Cv48q6gtdbV_0',
            '2023-08-15_Cv9kKKqtclv_0', '2023-08-16_CwAjpKAtHOr_0', '2023-08-17_CwC6dJKtF0L_0',
            '2023-08-19_CwIFDaRtCKA_0', '2023-08-20_CwKXHuZNZxP_0', '2023-08-20_CwKXHuZNZxP_1',
            '2023-08-20_CwKXHuZNZxP_2', '2023-08-20_CwKXHuZNZxP_3', '2023-08-24_CwVFnpwNYlz_0',
        ]],
        2024 => ['2024-08-09', '2024-08-23', [
            '2024-08-09_C-c46hVN0YJ_0', '2024-08-10_C-f3s26N6pK_0', '2024-08-11_C-hvKV2t6vT_0',
            '2024-08-14_C-pReoytJSa_0', '2024-08-15_C-sJUyONcwF_0', '2024-08-16_C-umO_Vty82_0',
            '2024-08-17_C-xoR0otnjV_0', '2024-08-17_C-xnnZnt-MP_0', '2024-08-17_C-xk-N8tEMn_0',
            '2024-08-17_C-xkJfENSu8_0', '2024-08-17_C-xj8Y7NLYv_0', '2024-08-17_C-xNCYcNBqu_0',
            '2024-08-20_C-4_tnht8Mt_0',
        ]],
        2025 => ['2025-08-08', '2025-08-21', [
            '2025-08-08_DNGYWE0tNcL_0', '2025-08-09_DNJOml5N64s_0', '2025-08-09_DNJAH36tWRD_0',
            '2025-08-10_DNLicXEtuMT_0', '2025-08-12_DNQG1jFNZds_0', '2025-08-14_DNWVSlMAFi9_0',
            '2025-08-15_DNYACykt6zp_0', '2025-08-16_DNalisINhDW_0', '2025-08-17_DNdPaoqNhzq_0',
            '2025-08-19_DNiaoKeNRzU_0', '2025-08-20_DNku3WSN7Gx_0',
        ]],
        2026 => ['2026-08-07', '2026-08-24', [
            '2026-08-07_Dbv2AygtR0g_0', '2026-08-08_DbyYg6ntm-U_0', '2026-08-09_Db0tdtptJBK_0',
            '2026-08-10_Db3Uk9JNbEt_0', '2026-08-14_DcCAfXTt2qp_0', '2026-08-15_DcEPK6ktn4C_0',
            '2026-08-20_DcQyptRtoFg_0', '2026-08-22_DcWq4bJtp0y_0', '2026-08-24_DccFSJ8t5fD_0',
        ]],
    ],

    // The Christmas market, year => [first day, last day, place, photographs].
    // The first, in 2022, had no name; from 2023 it is "Viana Coração do Natal".
    'natal' => [
        2022 => ['2022-12-08', '2022-12-23', 'Praça da Liberdade, Viana do Castelo', [
            '2022-12-08_Cl544E6tGx0_0', '2022-12-09_Cl8rLeNNun5_0', '2022-12-10_Cl_MoC3NX0e_0',
            '2022-12-11_CmCJTKMMown_0', '2022-12-12_CmEuY2lNuZS_0', '2022-12-15_CmMhMB4snCi_0',
            '2022-12-18_CmUInI7NleF_0',
        ]],
        2023 => ['2023-12-08', '2023-12-23', 'Praça da Liberdade, Viana do Castelo', [
            '2023-12-08_C0mdFi5taa0_0', '2023-12-09_C0pEVWStAGW_0', '2023-12-11_C0tfHldt5-A_0',
            '2023-12-14_C016lIMtJye_0', '2023-12-15_C04PS3hNaL__0', '2023-12-16_C06PHcyt41A_0',
            '2023-12-17_C09ON5uNXQw_0', '2023-12-18_C1AMdO5NLIB_0', '2023-12-19_C1C6n-qNCoP_0',
            '2023-12-19_C1CogXioqrR_0', '2023-12-21_C1IWC-RtZim_0', '2023-12-22_C1KE-2YNXeE_0',
            '2023-12-23_C1MkP5yN_eA_0',
        ]],
        2024 => ['2024-12-06', '2024-12-23', 'Praça da Liberdade, Viana do Castelo', [
            '2024-12-06_DDPJ9VotOv0_0', '2024-12-07_DDRvVsxNDN8_0', '2024-12-08_DDUQXTZtND9_0',
            '2024-12-10_DDZ97YWty_w_0', '2024-12-11_DDcSst6NZQg_0', '2024-12-12_DDeipTzsv2k_0',
            '2024-12-13_DDhyCv6Ni8k_0', '2024-12-14_DDkW9FjIqAW_0', '2024-12-15_DDmOfUoNczN_0',
            '2024-12-16_DDpOWmXNyez_0', '2024-12-19_DDxI4met9vZ_0', '2024-12-20_DDzPX5Gta9n_0',
            '2024-12-21_DD15HPFNz-c_0', '2024-12-22_DD4iEzZIJyQ_0', '2024-12-23_DD6uju9NOnf_0',
            '2024-12-25_DEAkOeEtSoT_0',
        ]],
        2025 => ['2025-12-05', '2025-12-23', 'Avenida dos Combatentes, Viana do Castelo', [
            '2025-12-05_DR4ek3rDZF4_0', '2025-12-08_DSAfrpUDfR5_0', '2025-12-09_DSC-C8ZjXhi_0',
            '2025-12-10_DSFrOuHDV9b_0', '2025-12-11_DSImylijTcc_0', '2025-12-12_DSKkVt9jbpd_0',
            '2025-12-13_DSNOFH3Db1l_0', '2025-12-16_DSVOpAGDVRm_0', '2025-12-17_DSXxBIZDeqU_0',
            '2025-12-19_DScawvTDa8C_0', '2025-12-21_DSh6iE5DZ6t_0', '2025-12-23_DSnYUwRDRMP_0',
        ]],
    ],

    // Pictures that aren't the workshop's own, said so in their alt text.
    'credits' => [
        '2013-08-12_fb501636906581924' => 'o cartaz da festa',
        '2021-08-23_CS7Kx-ytc1V_0' => 'fotografia © Arménio Belo',
        '2022-08-22_Chjtqzyt-uE_0' => 'fotografia VianaFestas',
    ],
];
