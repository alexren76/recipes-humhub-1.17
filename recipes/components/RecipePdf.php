<?php

namespace humhub\modules\recipes\components;

use humhub\modules\recipes\models\Allergens;
use humhub\modules\recipes\models\Recipe;
use Yii;

/** Costruisce il PDF di una ricetta, con dosi ricalcolate per $servings persone. */
class RecipePdf
{
    private $recipe;
    private $servings;
    private $url;
    private $author;

    public function __construct(Recipe $recipe, int $servings, string $url = '', string $author = '')
    {
        $this->recipe = $recipe;
        $this->servings = max(1, $servings);
        $this->url = $url;
        $this->author = $author;
    }

    public function render(): string
    {
        $t = static fn(string $m): string => Yii::t('RecipesModule.base', $m);
        $r = $this->recipe;
        $dark = [0.12, 0.12, 0.12];
        $grey = [0.42, 0.42, 0.42];
        $bullet = "\x95";

        $pdf = new SimplePdf();
        $pdf->title = (string) $r->title;
        $pdf->text((string) $r->title, 22, 2, $dark, 0, 1.2, 6);

        $meta = [];
        if ($r->category) {
            $meta[] = $r->category;
        }
        if ($r->difficulty) {
            $meta[] = $t('Difficoltà') . ': ' . (Recipe::difficulties()[$r->difficulty] ?? $r->difficulty);
        }
        if ($r->prep_time) {
            $meta[] = $t('Preparazione') . ': ' . $r->prep_time . ' min';
        }
        if ($r->cook_time) {
            $meta[] = $t('Cottura') . ': ' . $r->cook_time . ' min';
        }
        $meta[] = $t('Dosi per') . ' ' . $this->servings . ' ' . ($this->servings === 1 ? $t('persona') : $t('persone'));
        $pdf->text(implode('   |   ', $meta), 10, 1, $grey, 0, 1.4, 8);

        if (trim((string) $r->description) !== '') {
            $pdf->text((string) $r->description, 11, 1, $dark, 0, 1.4, 8);
        }

        // Immagini (max 6) con didascalia
        $count = 0;
        foreach ($r->getImages() as $m) {
            if ($count >= 6) {
                break;
            }
            $jpg = self::jpeg($m->getPath());
            if (!$jpg) {
                continue;
            }
            $big = ($count === 0);
            $pdf->image($jpg[0], $jpg[1], $jpg[2], $big ? 495 : 260, $big ? 270 : 170);
            if (trim((string) $m->caption) !== '') {
                $pdf->text((string) $m->caption, 9, 3, $grey, 0, 1.3, 6);
            }
            $count++;
        }

        $allergens = Allergens::labels($r->getAllergenList());
        if ($allergens) {
            $pdf->heading($t('Allergeni'));
            $pdf->text($t('Contiene') . ': ' . implode(', ', $allergens), 10.5, 2, $dark);
        }

        $ingredients = $r->getIngredientList();
        if ($ingredients) {
            $pdf->heading($t('Ingredienti') . ' (' . $this->servings . ' ' . ($this->servings === 1 ? $t('persona') : $t('persone')) . ')');
            $factor = $this->servings / max(1, (int) $r->base_servings);
            foreach ($ingredients as $ing) {
                $unit = (string) ($ing['unit'] ?? '');
                $qty = $ing['qty'] ?? null;
                if (is_numeric($qty)) {
                    [$q, $unit] = Recipe::formatAmount((float) $qty * $factor, $unit);
                    $line = trim($q . ' ' . $unit . ' ' . ($ing['name'] ?? ''));
                } else {
                    $line = trim($unit . ' ' . ($ing['name'] ?? ''));
                }
                if (!empty($ing['note'])) {
                    $line .= ' (' . $ing['note'] . ')';
                }
                $pdf->listItem($bullet, $line);
            }
        }

        if ($r->cook_method || $r->cook_temp || $r->cook_time || trim((string) $r->cook_notes) !== '') {
            $pdf->heading($t('Impostazioni di cottura'));
            if ($r->cook_method) {
                $pdf->text($t('Metodo') . ': ' . $r->cook_method, 10.5, 1, $dark, 0, 1.4, 1);
            }
            if ($r->cook_temp) {
                $pdf->text($t('Temperatura') . ': ' . $r->cook_temp . ' °C', 10.5, 1, $dark, 0, 1.4, 1);
            }
            if ($r->cook_time) {
                $pdf->text($t('Tempo di cottura') . ': ' . $r->cook_time . ' min', 10.5, 1, $dark, 0, 1.4, 1);
            }
            if (trim((string) $r->cook_notes) !== '') {
                $pdf->text((string) $r->cook_notes, 10.5, 3, $dark, 0, 1.4, 4);
            }
        }

        $steps = $r->getStepList();
        if ($steps) {
            $pdf->heading($t('Preparazione'));
            foreach ($steps as $i => $step) {
                $pdf->listItem(($i + 1) . '.', $step, 10.5, 20, 4);
            }
        }

        if (trim((string) $r->chef_tips) !== '') {
            $pdf->heading($t('Consigli dello chef'));
            $pdf->text((string) $r->chef_tips, 10.5, 3, $dark);
        }

        $videos = $r->getVideoEmbeds();
        if ($videos) {
            $pdf->heading($t('Video'));
            foreach ($videos as $v) {
                $pdf->listItem($bullet, $v['url'], 9);
            }
        }

        $pdf->space(14);
        $credit = trim(($this->author !== '' ? $t('Ricetta di') . ' ' . $this->author : '') . ($this->url !== '' ? '  -  ' . $this->url : ''), ' -');
        if ($credit !== '') {
            $pdf->text($credit, 8, 1, $grey);
        }

        return $pdf->output();
    }

    /** @return array|null [datiJpeg, larghezza, altezza] */
    private static function jpeg(string $path, int $maxW = 900): ?array
    {
        if (!is_file($path) || !function_exists('imagecreatefromstring')) {
            return null;
        }
        $data = @file_get_contents($path);
        $im = $data ? @imagecreatefromstring($data) : false;
        if (!$im) {
            return null;
        }
        $w = imagesx($im);
        $h = imagesy($im);
        $scale = min(1, $maxW / max(1, $w));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagejpeg($dst, null, 82);
        $jpg = ob_get_clean();
        imagedestroy($im);
        imagedestroy($dst);
        return $jpg ? [$jpg, $nw, $nh] : null;
    }
}
