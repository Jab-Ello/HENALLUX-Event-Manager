<?php

namespace App\Enums;

/**
 * Format du corps d'un App\Models\EmailTemplate -- distingue le vrai HTML
 * produit par l'editeur de texte enrichi (gras/listes/liens/tableaux, voir
 * resources/views/admin/mails/templates/_form.blade.php) du texte brut avec
 * retours a la ligne simples des templates crees avant cet editeur (rendu
 * historique via nl2br(), voir resources/views/emails/custom_template.blade.php).
 *
 * Determine deux choses au moment de l'envoi (voir App\Services\Automation\ActionExecutor
 * et App\Services\Automation\VariableRenderer) : si les variables ({{professor.first_name}}...)
 * doivent etre echappees individuellement avant d'etre inserees dans le corps
 * (necessaire en Html, ou le corps est affiche tel quel -- inutile en Text, ou
 * tout le corps est echappe d'un bloc), et si le corps est affiche tel quel ou
 * passe par nl2br(e()).
 */
enum EmailBodyFormat: string
{
    case Html = 'html';
    case Text = 'text';
}
