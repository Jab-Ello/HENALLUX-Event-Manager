<?php

/*
|--------------------------------------------------------------------------
| Lignes de langue pour la validation (français)
|--------------------------------------------------------------------------
|
| L'application est entièrement en français (config('app.locale') = 'fr'),
| mais Laravel 11+ ne fournit ses messages de validation par défaut qu'en
| anglais (embarqués dans le framework, voir "php artisan lang:publish") :
| sans ce fichier, toute règle de validation non explicitement surchargée
| par le tableau messages() d'un FormRequest s'affichait donc en anglais
| ("The :attribute field is required.") au milieu d'une interface
| entièrement française. Ce fichier comble ce manque pour les règles
| réellement utilisées par l'application (voir app/Http/Requests/**).
|
*/

return [

    'accepted' => 'Le champ :attribute doit être accepté.',
    'accepted_if' => 'Le champ :attribute doit être accepté lorsque :other vaut :value.',
    'active_url' => 'Le champ :attribute n\'est pas une URL valide.',
    'after' => 'Le champ :attribute doit être une date postérieure à :date.',
    'after_or_equal' => 'Le champ :attribute doit être une date postérieure ou égale à :date.',
    'alpha' => 'Le champ :attribute ne doit contenir que des lettres.',
    'alpha_dash' => 'Le champ :attribute ne doit contenir que des lettres, des chiffres, des tirets et des tirets bas.',
    'alpha_num' => 'Le champ :attribute ne doit contenir que des lettres et des chiffres.',
    'array' => 'Le champ :attribute doit être un tableau.',
    'before' => 'Le champ :attribute doit être une date antérieure à :date.',
    'before_or_equal' => 'Le champ :attribute doit être une date antérieure ou égale à :date.',
    'between' => [
        'array' => 'Le champ :attribute doit contenir entre :min et :max éléments.',
        'file' => 'Le champ :attribute doit être compris entre :min et :max kilo-octets.',
        'numeric' => 'Le champ :attribute doit être compris entre :min et :max.',
        'string' => 'Le champ :attribute doit contenir entre :min et :max caractères.',
    ],
    'boolean' => 'Le champ :attribute doit être vrai ou faux.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'current_password' => 'Le mot de passe actuel est incorrect.',
    'date' => 'Le champ :attribute n\'est pas une date valide.',
    'date_equals' => 'Le champ :attribute doit être une date égale à :date.',
    'date_format' => 'Le champ :attribute ne correspond pas au format :format.',
    'decimal' => 'Le champ :attribute doit avoir :decimal décimales.',
    'different' => 'Les champs :attribute et :other doivent être différents.',
    'digits' => 'Le champ :attribute doit contenir :digits chiffres.',
    'digits_between' => 'Le champ :attribute doit contenir entre :min et :max chiffres.',
    'distinct' => 'Le champ :attribute a une valeur en double.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'ends_with' => 'Le champ :attribute doit se terminer par l\'une des valeurs suivantes : :values.',
    'enum' => 'La valeur sélectionnée pour :attribute n\'est pas valide.',
    'exists' => 'La valeur sélectionnée pour :attribute n\'est pas valide.',
    'file' => 'Le champ :attribute doit être un fichier.',
    'filled' => 'Le champ :attribute doit avoir une valeur.',
    'gt' => [
        'array' => 'Le champ :attribute doit contenir plus de :value éléments.',
        'file' => 'Le champ :attribute doit être supérieur à :value kilo-octets.',
        'numeric' => 'Le champ :attribute doit être supérieur à :value.',
        'string' => 'Le champ :attribute doit contenir plus de :value caractères.',
    ],
    'gte' => [
        'array' => 'Le champ :attribute doit contenir au moins :value éléments.',
        'file' => 'Le champ :attribute doit être supérieur ou égal à :value kilo-octets.',
        'numeric' => 'Le champ :attribute doit être supérieur ou égal à :value.',
        'string' => 'Le champ :attribute doit contenir au moins :value caractères.',
    ],
    'image' => 'Le champ :attribute doit être une image.',
    'in' => 'La valeur sélectionnée pour :attribute n\'est pas valide.',
    'in_array' => 'Le champ :attribute n\'existe pas dans :other.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'ip' => 'Le champ :attribute doit être une adresse IP valide.',
    'json' => 'Le champ :attribute doit être une chaîne JSON valide.',
    'lt' => [
        'array' => 'Le champ :attribute doit contenir moins de :value éléments.',
        'file' => 'Le champ :attribute doit être inférieur à :value kilo-octets.',
        'numeric' => 'Le champ :attribute doit être inférieur à :value.',
        'string' => 'Le champ :attribute doit contenir moins de :value caractères.',
    ],
    'lte' => [
        'array' => 'Le champ :attribute ne doit pas contenir plus de :value éléments.',
        'file' => 'Le champ :attribute doit être inférieur ou égal à :value kilo-octets.',
        'numeric' => 'Le champ :attribute doit être inférieur ou égal à :value.',
        'string' => 'Le champ :attribute doit contenir au maximum :value caractères.',
    ],
    'max' => [
        'array' => 'Le champ :attribute ne doit pas contenir plus de :max éléments.',
        'file' => 'Le champ :attribute ne doit pas dépasser :max kilo-octets.',
        'numeric' => 'Le champ :attribute ne doit pas être supérieur à :max.',
        'string' => 'Le champ :attribute ne doit pas contenir plus de :max caractères.',
    ],
    'mimes' => 'Le champ :attribute doit être un fichier de type : :values.',
    'min' => [
        'array' => 'Le champ :attribute doit contenir au moins :min éléments.',
        'file' => 'Le champ :attribute doit être d\'au moins :min kilo-octets.',
        'numeric' => 'Le champ :attribute doit être supérieur ou égal à :min.',
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'not_in' => 'La valeur sélectionnée pour :attribute n\'est pas valide.',
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'present' => 'Le champ :attribute doit être présent.',
    'prohibited' => 'Le champ :attribute est interdit.',
    'regex' => 'Le format du champ :attribute n\'est pas valide.',
    'required' => 'Le champ :attribute est obligatoire.',
    'required_if' => 'Le champ :attribute est obligatoire lorsque :other vaut :value.',
    'required_unless' => 'Le champ :attribute est obligatoire, sauf si :other est :values.',
    'required_with' => 'Le champ :attribute est obligatoire lorsque :values est présent.',
    'required_with_all' => 'Le champ :attribute est obligatoire lorsque :values sont présents.',
    'required_without' => 'Le champ :attribute est obligatoire lorsque :values n\'est pas présent.',
    'required_without_all' => 'Le champ :attribute est obligatoire lorsqu\'aucun des :values n\'est présent.',
    'same' => 'Les champs :attribute et :other doivent être identiques.',
    'size' => [
        'array' => 'Le champ :attribute doit contenir :size éléments.',
        'file' => 'Le champ :attribute doit être de :size kilo-octets.',
        'numeric' => 'Le champ :attribute doit être de :size.',
        'string' => 'Le champ :attribute doit contenir :size caractères.',
    ],
    'starts_with' => 'Le champ :attribute doit commencer par l\'une des valeurs suivantes : :values.',
    'string' => 'Le champ :attribute doit être une chaîne de caractères.',
    'unique' => 'La valeur du champ :attribute est déjà utilisée.',
    'uploaded' => 'Le téléversement du champ :attribute a échoué.',
    'url' => 'Le champ :attribute doit être une URL valide.',
    'uuid' => 'Le champ :attribute doit être un UUID valide.',

    /*
    |--------------------------------------------------------------------------
    | Lignes de langue personnalisées
    |--------------------------------------------------------------------------
    |
    | Ici, vous pouvez indiquer des messages de validation personnalisés
    | pour les attributs en utilisant la convention "attribut.règle" afin
    | de nommer rapidement une ligne de validation spécifique. Les
    | FormRequest de l'application définissent déjà leurs propres messages
    | pour les cas métier les plus importants (voir messages() dans
    | app/Http/Requests/**) ; ce tableau ne couvre que le reste.
    |
    */

    'custom' => [],

    /*
    |--------------------------------------------------------------------------
    | Noms des attributs personnalisés
    |--------------------------------------------------------------------------
    |
    | Les lignes suivantes servent à remplacer le nom "brut" d'un champ
    | (ex : "domain_id") par un libellé lisible ("domaine") dans les
    | messages ci-dessus lorsqu'aucun message spécifique n'a été défini.
    |
    */

    'attributes' => [
        'address' => 'adresse',
        'addresses' => 'adresses',
        'attendance_count' => 'nombre de personnes rencontrées',
        'attendance_notes' => 'remarque',
        'audience_type' => 'audience',
        'body' => 'corps du message',
        'closes_at' => 'heure de fermeture',
        'current_password' => 'mot de passe actuel',
        'delay_unit' => 'unité du délai',
        'delay_value' => 'valeur du délai',
        'description' => 'description',
        'direction' => 'sens',
        'domain_id' => 'domaine',
        'domain_ids' => 'domaines',
        'email' => 'adresse e-mail',
        'email_template_id' => 'template de contenu',
        'enabled' => 'activé',
        'event_date' => 'date de l\'évènement',
        'event_stand_id' => 'stand',
        'event_time_slot_id' => 'tranche horaire',
        'first_name' => 'prénom',
        'from_address' => 'adresse d\'expédition',
        'from_name' => 'nom d\'expéditeur',
        'last_name' => 'nom',
        'max_profs' => 'nombre maximum de professeurs',
        'max_registrations' => 'nombre maximum d\'inscriptions',
        'min_profs' => 'nombre minimum de professeurs',
        'name' => 'nom',
        'open_to_all' => 'ouvert à tous',
        'opens_at' => 'heure d\'ouverture',
        'password' => 'mot de passe',
        'practical_info' => 'informations pratiques',
        'professeur_ids' => 'professeurs',
        'registration_deadline' => 'date limite d\'inscription',
        'registration_open' => 'ouverture des inscriptions',
        'role' => 'rôle',
        'section_id' => 'section',
        'section_ids' => 'sections',
        'site_name' => 'nom du site',
        'smtp_encryption' => 'chiffrement SMTP',
        'smtp_host' => 'serveur SMTP',
        'smtp_password' => 'mot de passe SMTP',
        'smtp_port' => 'port SMTP',
        'smtp_username' => 'identifiant SMTP',
        'subject' => 'sujet',
        'trigger_key' => 'déclencheur',
        'user_ids' => 'professeurs',
        'workload_cycle_reference_year' => 'année de référence du cycle',
        'workload_events_override' => 'nombre d\'évènements requis',
        'workload_input_type' => 'mode de saisie de la charge',
        'workload_tenths' => 'charge (en dixièmes)',
    ],

];
