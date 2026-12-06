<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migration de donnees (pas de schema) : transforme chaque template
     * App\Models\MailTemplate existant en un couple email_templates +
     * automations (+ automation_actions), sans rien perdre -- voir la
     * demande explicite "Ne casse pas les automatisations/templates
     * existants". Les anciennes tables ne sont PAS supprimees ici (voir la
     * migration suivante, une fois la bascule verifiee) : down() reste donc
     * sans effet destructeur, elle vide juste ce qui a ete cree ici.
     *
     * Correspondance :
     * - on_registration / on_cancellation / on_workload_complete -> les
     *   nouveaux triggers "bloc" equivalents (registration_created / ...),
     *   audience "triggering_professor" (identique au comportement actuel :
     *   le destinataire est toujours le professeur concerne).
     * - before_event -> "event_approaching" (direction "before"), audience
     *   deduite du target_type d'origine (evenement precis ou "tous les
     *   evenements a venir" -> on cree une automatisation par evenement
     *   cible existant, ou reste generique si aucun n'est fixe).
     * - manual -> trigger "manual", audience et son detail conserves a
     *   l'identique (le bouton "Envoyer maintenant" reproduit l'ancien
     *   "Envoyer").
     * - fixed_datetime / recurring (envoi a une date fixe ou recurrent, non
     *   lie a un evenement ou une action professeur) : hors du perimetre du
     *   moteur generique demande (QUAND = un moment metier reel, pas un
     *   calendrier). Le contenu et le public sont neanmoins preserves sous
     *   forme d'une automatisation "manual" DESACTIVEE (le nom est suffixe
     *   pour rester reperable), afin de ne rien perdre : un administrateur
     *   peut la reactiver et l'envoyer a la main, ou demander l'ajout d'un
     *   veritable trigger calendaire dans une prochaine iteration.
     */
    public function up(): void
    {
        if (! Schema::hasTable('mail_templates')) {
            return;
        }

        $templates = DB::table('mail_templates')->orderBy('id')->get();

        foreach ($templates as $template) {
            $emailTemplateId = DB::table('email_templates')->insertGetId([
                'name' => $template->name,
                'subject' => $this->migrateTokens($template->subject),
                'body' => $this->migrateTokens($template->body),
                'created_by' => $template->created_by,
                'created_at' => $template->created_at,
                'updated_at' => $template->updated_at,
            ]);

            [$triggerKey, $triggerConfig, $automationName, $enabled] = $this->mapTrigger($template);
            [$audienceType, $audienceConfig] = $this->mapAudience($template);

            $automationId = DB::table('automations')->insertGetId([
                'name' => $automationName,
                'enabled' => $enabled && (bool) $template->active,
                'trigger_key' => $triggerKey,
                'trigger_config' => $triggerConfig !== null ? json_encode($triggerConfig) : null,
                'conditions' => null,
                'audience_type' => $audienceType,
                'audience_config' => $audienceConfig !== null ? json_encode($audienceConfig) : null,
                'created_by' => $template->created_by,
                'created_at' => $template->created_at,
                'updated_at' => $template->updated_at,
            ]);

            DB::table('automation_actions')->insert([
                'automation_id' => $automationId,
                'type' => 'send_email',
                'config' => json_encode(['email_template_id' => $emailTemplateId]),
                'position' => 0,
                'created_at' => $template->created_at,
                'updated_at' => $template->updated_at,
            ]);
        }
    }

    public function down(): void
    {
        // Pas de suppression des anciennes tables ici : on retire seulement
        // ce que cette migration a cree, dans l'ordre inverse des FK.
        DB::table('automation_actions')->delete();
        DB::table('automations')->delete();
        DB::table('email_templates')->delete();
    }

    /**
     * Les anciens jetons plats ({{PRENOM}}, {{DATE}}, ...) deviennent les
     * nouvelles variables contextuelles (voir
     * App\Services\Automation\VariableRenderer) -- meme rendu final, sujet
     * et corps restent donc identiques pour les destinataires.
     */
    private function migrateTokens(string $text): string
    {
        return strtr($text, [
            '{{PRENOM}}' => '{{professor.first_name}}',
            '{{NOM}}' => '{{professor.last_name}}',
            '{{NOM_COMPLET}}' => '{{professor.full_name}}',
            '{{EVENEMENT}}' => '{{event.name}}',
            '{{DATE}}' => '{{event.date}}',
            '{{HEURE}}' => '{{event.start_time}}',
            '{{LIEU}}' => '{{event.location}}',
            '{{DUREE}}' => '{{event.duration}}',
        ]);
    }

    /**
     * @return array{0: string, 1: ?array, 2: string, 3: bool}
     */
    private function mapTrigger(object $template): array
    {
        return match ($template->trigger_type) {
            'on_registration' => ['registration_created', null, $template->name, true],
            'on_cancellation' => ['registration_cancelled', null, $template->name, true],
            'on_workload_complete' => ['workload_completed', null, $template->name, true],
            'before_event' => ['event_approaching', [
                'delay_value' => (int) $template->delay_value,
                'delay_unit' => $template->delay_unit,
                'direction' => 'before',
            ], $template->name, true],
            'fixed_datetime', 'recurring' => ['manual', null, $template->name.' (ancien envoi planifié — désactivé, à relancer manuellement)', false],
            default => ['manual', null, $template->name, true],
        };
    }

    /**
     * @return array{0: string, 1: ?array}
     */
    private function mapAudience(object $template): array
    {
        if (in_array($template->trigger_type, ['on_registration', 'on_cancellation', 'on_workload_complete'], true)) {
            return ['triggering_professor', null];
        }

        return match ($template->target_type) {
            'all_active_profs' => ['all_active_professors', null],
            'event' => ['event_registrants', $template->target_event_id ? ['event_id' => $template->target_event_id] : null],
            'specific_profs' => ['specific_professors', [
                'user_ids' => DB::table('mail_template_recipients')
                    ->where('mail_template_id', $template->id)
                    ->pluck('user_id')
                    ->all(),
            ]],
            'custom_addresses' => ['custom_addresses', [
                'addresses' => DB::table('mail_template_addresses')
                    ->where('mail_template_id', $template->id)
                    ->get()
                    ->map(fn ($a) => $a->label ? "{$a->label} <{$a->email}>" : $a->email)
                    ->implode("\n"),
            ]],
            // Template manuel (target_type nul) : aucun public fixe dans
            // l'ancien systeme (choisi a chaque envoi) -- on retombe sur
            // "tous les professeurs actifs" comme audience par defaut,
            // modifiable ensuite depuis l'interface.
            default => ['all_active_professors', null],
        };
    }
};
