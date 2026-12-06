<?php

/*
|--------------------------------------------------------------------------
| Lignes de langue pour la réinitialisation de mot de passe (français)
|--------------------------------------------------------------------------
|
| Ces clés correspondent aux constantes du password broker Laravel
| (Illuminate\Support\Facades\Password) : __( ) est appelé directement
| sur la valeur retournée par Password::sendResetLink()/reset() dans
| App\Http\Controllers\Auth\ForgotPasswordController et
| App\Http\Controllers\Auth\ResetPasswordController. Sans ce fichier,
| ces messages (le contenu même des notifications "mot de passe oublié")
| s'affichaient en anglais, faute de traduction française par défaut
| dans Laravel 11+ (voir lang/fr/validation.php pour le même problème).
|
*/

return [

    'reset' => 'Votre mot de passe a été réinitialisé.',
    'sent' => 'Un e-mail contenant le lien de réinitialisation vous a été envoyé.',
    'throttled' => 'Veuillez patienter avant de réessayer.',
    'token' => 'Ce lien de réinitialisation de mot de passe n\'est pas valide ou a expiré.',
    'user' => 'Aucun compte ne correspond à cette adresse e-mail.',

];
