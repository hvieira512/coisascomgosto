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
        'Preto, Branco e Vermelho' => [['Preto', 'Branco', 'Vermelho'], ['Bordados']],
        'Preto Floral' => [['Preto', 'Vermelho', 'Verde', 'Amarelo'], ['Trajes']],
        'Fúcsia e Branco' => [['Fúcsia', 'Branco'], ['Filigrana']],
        'Rosa e Branco' => [['Rosa', 'Branco'], ['Filigrana']],
        'Dourado e Vermelho' => [['Dourado', 'Vermelho'], []],
        'Dourado e Azul' => [['Dourado', 'Azul'], []],
        'Dourado e Verde' => [['Dourado', 'Verde'], []],
    ],

    // name => [Lucide icon, description]
    'types' => [
        'Caixa' => ['box', 'Caixas de madeira pintadas à mão, para guardar joias, bijutaria ou recordações.'],
        'Moldura' => ['image', 'Molduras de fotografia pintadas à mão, com a filigrana ou os bordados à volta da janela.'],
        'Coração de Viana' => ['heart', 'O coração de Viana recortado em madeira, com um nome ou uma figura em traje.'],
        'Bastidor' => ['flower-2', 'O bastidor de bordar com o tecido pintado à mão e um nome ao centro.'],
        'Enfeite de Natal' => ['gift', 'Enfeites para a árvore de Natal, com o coração de Viana pintado à mão.'],
        'Presépio' => ['star', 'O presépio minhoto: Manel e Maria em traje, modelados à mão.'],
        'Oratório' => ['house', 'Oratórios inteiramente feitos à mão, com a imagem modelada lá dentro.'],
        'Quadro' => ['palette', 'Quadros pintados à mão sobre madeira.'],
        'Íman' => ['magnet', 'Ímanes em forma de coração de Viana, em várias cores.'],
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
                ['seed/caixa-lenco-branco-dourado-2.jpg', 'Caixa branca com rosas na tampa e filigrana dourada'],
                ['seed/caixa-lenco-branco-dourado.jpg', 'Caixa branca de fecho dourado, com rosas na tampa'],
            ],
            'Branco e Prateado' => [
                ['seed/caixa-lenco-branco-prateado.jpg', 'Caixa branca com rosas na tampa e filigrana prateada'],
                ['caixa-lenco-rosas.jpg', 'Caixa branca com as rosas do lenço na tampa'],
            ],
            'Preto e Dourado' => [['seed/caixa-lenco-preto-dourado.jpg', 'Caixa preta com rosas na tampa e filigrana dourada']],
            'Preto e Prateado' => [
                ['seed/caixa-lenco-preto-prateado-2.jpg', 'Caixa preta com rosas vermelhas na tampa e filigrana prateada'],
                ['seed/caixa-lenco-preto-prateado.jpg', 'Caixa preta de dobradiças douradas, com rosas na tampa'],
            ],
            'Azul e Branco' => [['seed/caixa-lenco-azul-branco.jpg', 'Caixa branca com o lenço azul e vermelho na tampa e filigrana azul']],
        ]],
        'Guarda-joias Bordado' => ['Caixa', 'Guarda-joias pintado à mão com os bordados a três cores: corações e ramagens a vermelho e azul sobre o branco. Abre para três divisórias.', ['Madeira'], [
            'Branco, Vermelho e Azul' => [
                ['seed/guarda-joias-bordado-1.jpg', 'Guarda-joias branco com corações e ramagens a vermelho e azul'],
                ['seed/guarda-joias-bordado-2.jpg', 'O guarda-joias aberto, com três divisórias e ramagens por dentro da tampa'],
            ],
        ]],
        'Caixa Redonda Filigrana' => ['Caixa', 'Caixa redonda com o coração de filigrana desenhado na tampa.', ['Madeira'], [
            'Preto e Prateado' => [
                ['seed/caixa-redonda-preto-prateado.jpg', 'Caixa redonda preta com coração de filigrana prateado'],
                ['seed/caixa-redonda-preto-prateado-2.jpg', 'A tampa da caixa redonda preta, com o coração prateado de perto'],
            ],
            'Vermelho e Branco' => [['seed/caixa-redonda-vermelho-branco.jpg', 'Duas caixas redondas vermelhas com coração de filigrana branco']],
            'Rosa e Branco' => [['seed/caixa-redonda-rosa-branco.jpg', 'Caixa redonda cor-de-rosa com coração de filigrana branco']],
            'Preto e Dourado' => [
                ['seed/caixa-redonda-preto-dourado-2.jpg', 'Caixa redonda preta com coração de filigrana dourado'],
                ['seed/caixa-redonda-preto-dourado.jpg', 'Caixa redonda preta com coração de filigrana dourado, de lado'],
            ],
            'Branco e Dourado' => [['caixa-redonda-dourado.jpg', 'Caixa redonda branca com coração de filigrana dourado']],
            'Azul e Branco' => [
                ['seed/caixa-redonda-azul-branco.jpg', 'Caixa redonda branca com coração de filigrana azul'],
                ['caixa-redonda-azul.jpg', 'Três caixas redondas brancas com filigrana azul'],
            ],
        ]],
        'Caixa Bordada' => ['Caixa', 'Tampa preta com um coração rendado a branco, como os bordados de Viana, sobre uma base vermelha às riscas.', ['Madeira'], [
            'Preto, Branco e Vermelho' => [['seed/caixa-bordado-preto-vermelho.jpg', 'Caixa de tampa preta com coração rendado branco e base vermelha']],
        ]],
        'Caixa Coração' => ['Caixa', 'Caixa em forma de coração, com a filigrana a dourado sobre a tampa.', ['Madeira'], [
            'Vermelho e Dourado' => [['caixa-coracao-vermelho.jpg', 'Caixa vermelha em forma de coração com filigrana dourada']],
        ]],
        'Caixinha Bordada com Nome' => ['Caixa', 'Caixinha branca com os bordados em cor-de-rosa: um coração rendado ao centro e o nome de quem a recebe.', ['Madeira'], [
            'Branco e Rosa' => [
                ['seed/caixinha-bordada-nome-1.jpg', 'Caixinha branca com coração bordado cor-de-rosa e o nome Mafalda'],
                ['seed/caixinha-bordada-nome-2.jpg', 'Caixinha branca com flor bordada cor-de-rosa e o nome Matilde'],
            ],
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
            'Branco e Prateado' => [
                ['seed/moldura-filigrana-branco-prateado.jpg', 'Duas molduras brancas com coração de filigrana prateado'],
                ['moldura-branco.jpg', 'Moldura branca com filigrana prateada'],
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
        'Moldura para Três Fotografias' => ['Moldura', 'Moldura para três fotografias, decorada com os motivos dos bordados em prateado.', ['Madeira'], [
            'Preto e Prateado' => [['seed/moldura-tres-fotos.jpg', 'Moldura preta para três fotografias com ramagens prateadas']],
        ]],
        'Moldura Manel e Maria' => ['Moldura', 'Moldura vermelha com ramagens brancas e, ao canto, o Manel e a Maria sobre um coração.', ['Madeira', 'Pasta de modelar'], [
            'Vermelho e Branco' => [['seed/moldura-manel-maria-vermelho.jpg', 'Moldura vermelha com o Manel e a Maria em traje sobre um coração branco']],
        ]],
        'Presépio Minhoto' => ['Presépio', 'O Manel e a Maria em traje, com o Menino, sobre um coração de Viana em filigrana dourada. Com o traje em vermelho, azul ou verde.', ['Madeira', 'Pasta de modelar'], [
            'Dourado e Vermelho' => [
                ['seed/presepio-vermelho.jpg', 'Presépio minhoto com a Maria de lenço vermelho sobre um coração dourado'],
                ['manel-e-maria.jpg', 'O Manel e a Maria em traje sobre um coração dourado'],
                ['seed/presepio-coracao-dourado.jpg', 'Presépios minhotos sobre corações de filigrana dourada'],
            ],
            'Dourado e Azul' => [['seed/presepio-azul.jpg', 'Presépio minhoto com a Maria de lenço azul sobre um coração dourado']],
            'Dourado e Verde' => [['seed/presepio-verde.jpg', 'Presépio minhoto com a Maria de lenço verde sobre um coração dourado']],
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
                ['seed/coracao-nome-vermelho-2.jpg', 'Coração de pendurar vermelho com o nome Sandra a dourado'],
                ['coracao-vermelho-nome.jpg', 'Coração de Viana vermelho com letras douradas, na árvore'],
            ],
            'Branco e Dourado' => [
                ['coracao-branco-nome.jpg', 'Coração de Viana branco com nome escrito a dourado'],
                ['coracao-natal-nome.jpg', 'Coração de Viana branco com nome escrito a dourado, na mão'],
                ['coracao-natal-branco.jpg', 'Coração de Viana branco com nome, na árvore'],
            ],
            'Rosa e Branco' => [
                ['seed/coracao-nome-rosa-1.jpg', 'Coração de pendurar cor-de-rosa com o nome Leonor a branco'],
                ['seed/coracao-nome-rosa-2.jpg', 'Coração de pendurar cor-de-rosa com o nome Francisca a branco'],
            ],
            'Azul e Branco' => [['seed/coracao-nome-azul-branco.jpg', 'Coração de pendurar azul com o nome Artur a branco']],
        ]],
        'Senhora d\'Agonia no Coração' => ['Coração de Viana', 'Devoção no coração: a Nossa Senhora da Agonia modelada à mão, sobre um coração de Viana branco com a filigrana a dourado.', ['Madeira', 'Pasta de modelar'], [
            'Branco e Dourado' => [
                ['seed/senhora-agonia-coracao-1.jpg', 'A Senhora da Agonia modelada sobre um coração branco e dourado'],
                ['seed/senhora-agonia-coracao-2.jpg', 'A Senhora da Agonia sobre o coração, diante da capela'],
                ['seed/senhora-agonia-coracao-3.jpg', 'A Senhora da Agonia sobre o coração branco e dourado, num fundo azul'],
            ],
            'Azul e Branco' => [['seed/senhora-agonia-coracao-azul.jpg', 'A Senhora da Agonia sobre um coração branco com a filigrana a azul']],
        ]],
        'Coração com Figura' => ['Coração de Viana', 'Coração de Viana de pé, com uma figura em traje modelada à mão e uma palavra escrita a dourado.', ['Madeira', 'Pasta de modelar'], [
            'Branco e Dourado' => [['coracao-mesa-figura.jpg', 'Coração de pé com uma figura em traje minhoto']],
        ]],
        'Bastidor com Nome' => ['Bastidor', 'Bastidor com o coração de Viana e um nome pintados à mão sobre o tecido.', ['Madeira', 'Tecido'], [
            'Azul e Branco' => [['bastidor-azul-nome.jpg', 'Bastidor com coração azul e um nome']],
            'Branco e Prateado' => [['bastidor-nome.jpg', 'Bastidor com um nome ao centro entre ramagens prateadas']],
        ]],
        'Mini Bastidor' => ['Bastidor', 'Um bastidor pequenino, que cabe na palma da mão, com o coração de Viana pintado em cor-de-rosa.', ['Madeira', 'Tecido'], [
            'Rosa e Branco' => [['seed/mini-bastidor-rosa.jpg', 'Mini bastidor na mão, com coração de filigrana cor-de-rosa']],
        ]],
        'Bastidor de Natal' => ['Enfeite de Natal', 'Pequeno bastidor para pendurar na árvore, com o coração de Viana pintado e um laço.', ['Madeira', 'Tecido'], [
            'Branco e Dourado' => [
                ['bastidor-dourado.jpg', 'Bastidor branco com coração dourado e laço vermelho'],
                ['bola-natal-branco.jpg', 'Bastidor branco com coração dourado, na árvore'],
            ],
            'Azul-marinho e Dourado' => [['bola-natal-azul.jpg', 'Bastidor azul-escuro com coração dourado, pendurado na árvore']],
            'Vermelho e Branco' => [['bola-natal-vermelho.jpg', 'Três bastidores vermelhos com coração branco']],
        ]],
        'Escova de Cabelo' => ['Escova', 'Escova de cabelo com as costas pintadas à mão: a filigrana, os bordados ou as flores dos trajes, em muitas cores.', ['Madeira'], [
            'Preto e Prateado' => [['seed/escovas-cores.jpg', 'Escovas de cabelo pintadas em várias cores']],
            'Preto Floral' => [['seed/escova-trajes-preto.jpg', 'Escovas de cabelo pretas com flores pintadas']],
            'Azul e Branco' => [['seed/escova-azul-branco.jpg', 'Escova de cabelo azul com coração de filigrana branco']],
        ]],
        'Íman Coração Viana é Amor' => ['Íman', 'Íman em forma de coração de Viana, com "Viana é Amor" escrito à mão.', ['Madeira'], [
            'Vermelho e Dourado' => [
                ['seed/imanes-coracao-2.jpg', 'Doze ímanes em coração de Viana, em várias cores'],
                ['seed/imanes-coracao.jpg', 'Ímanes em coração de Viana em várias cores'],
            ],
        ]],
        'Abre-cápsulas Filigrana' => ['Abre-cápsulas', 'Abre-cápsulas de madeira com as volutas da filigrana pintadas na pega.', ['Madeira'], [
            'Preto e Dourado' => [['abre-capsulas.jpg', 'Três abre-cápsulas de madeira com filigrana pintada']],
        ]],
    ],
];
