<?php

namespace humhub\modules\recipes\models;

use Yii;
use yii\helpers\Html;

/**
 * Catalogo dei 14 allergeni principali (Reg. UE 1169/2011).
 * Per cambiare un'icona basta modificare l'emoji qui sotto.
 */
class Allergens
{
    public static function all(): array
    {
        $t = static fn(string $m): string => Yii::t('RecipesModule.base', $m);

        return [
            'glutine' => ['icon' => '🌾', 'label' => $t('Glutine')],
            'crostacei' => ['icon' => '🦐', 'label' => $t('Crostacei')],
            'uova' => ['icon' => '🥚', 'label' => $t('Uova')],
            'pesce' => ['icon' => '🐟', 'label' => $t('Pesce')],
            'arachidi' => ['icon' => '🥜', 'label' => $t('Arachidi')],
            'soia' => ['icon' => '🌱', 'label' => $t('Soia')],
            'latte' => ['icon' => '🥛', 'label' => $t('Latte e derivati')],
            'guscio' => ['icon' => '🌰', 'label' => $t('Frutta a guscio')],
            'sedano' => ['icon' => '🥬', 'label' => $t('Sedano')],
            'senape' => ['icon' => '🌭', 'label' => $t('Senape')],
            'sesamo' => ['icon' => '🥯', 'label' => $t('Semi di sesamo')],
            'solfiti' => ['icon' => '🍷', 'label' => $t('Solfiti')],
            'lupini' => ['icon' => '🌼', 'label' => $t('Lupini')],
            'molluschi' => ['icon' => '🐚', 'label' => $t('Molluschi')],
        ];
    }

    public static function labels(array $keys): array
    {
        $all = self::all();
        $out = [];
        foreach ($keys as $k) {
            if (isset($all[$k])) {
                $out[] = $all[$k]['label'];
            }
        }
        return $out;
    }

    public static function html(array $keys, bool $labels = true): string
    {
        $all = self::all();
        $out = '';
        foreach ($keys as $k) {
            if (!isset($all[$k])) {
                continue;
            }
            $label = Html::encode($all[$k]['label']);
            $out .= '<span class="rcp-allergen" title="' . $label . '">'
                . '<span class="rcp-allergen-icon" aria-hidden="true">' . $all[$k]['icon'] . '</span>'
                . ($labels ? '<span class="rcp-allergen-label">' . $label . '</span>' : '<span class="sr-only visually-hidden">' . $label . '</span>')
                . '</span>';
        }
        return $out;
    }
}
