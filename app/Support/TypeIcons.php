<?php

namespace App\Support;

/**
 * The icon drawn on a piece that has no photograph yet. A type may carry its own
 * Lucide icon name, chosen on the Tipos page; otherwise one is guessed from its
 * name. Product responses carry the resolved icon, so the browser keeps no copy
 * of this table. /product-types deliberately does not resolve it: the dashboard
 * offers "Adivinhar pelo nome" only while it can tell a guess from a choice.
 */
class TypeIcons
{
    public const DEFAULT = 'gift';

    // First match wins, so specific shapes precede generic containers.
    private const ICONS = [
        '/cora[çc][ãa]o|heart/iu' => 'heart',
        '/moldura|quadro|frame|foto/iu' => 'image',
        '/bastidor|hoop/iu' => 'circle-dashed',
        '/escova|brush|cabelo/iu' => 'brush',
        '/redond|circul|round/iu' => 'circle-dot',
        '/caixa|box|estojo/iu' => 'box',
        '/len[çc]o|pano|tecido|cloth/iu' => 'scroll',
        '/[íi]man|magnet/iu' => 'magnet',
        '/chave|key/iu' => 'key',
    ];

    public static function for(?string $icon, ?string $name): string
    {
        if ($icon) {
            return $icon;
        }

        foreach (self::ICONS as $pattern => $guess) {
            if (preg_match($pattern, (string) $name)) {
                return $guess;
            }
        }

        return self::DEFAULT;
    }
}
