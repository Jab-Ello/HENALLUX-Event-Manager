<?php

namespace Tests\Feature;

use App\Enums\AutomationAudienceType;
use App\Enums\AutomationTriggerType;
use App\Enums\ConditionOperator;
use App\Jobs\RunDelayedAutomationJob;
use App\Jobs\SendAutomationEmailJob;
use App\Mail\CustomTemplateMail;
use App\Models\Automation;
use App\Models\AutomationAction;
use App\Models\AutomationRun;
use App\Models\Domain;
use App\Models\EmailTemplate;
use App\Models\Event;
use App\Models\User;
use App\Services\Automation\AutomationEngine;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Couvre le moteur d'automatisation generique (voir
 * App\Services\Automation\AutomationEngine) : declenchement immediat sur
 * inscription/desinscription, conditions AND/OR, audience separee du
 * declencheur, rendu des variables, anti-doublon du planificateur.
 */
class AutomationTest extends TestCase
{
    use RefreshDatabase;

    private function makeAutomation(array $overrides = []): Automation
    {
        $template = EmailTemplate::create([
            'name' => 'Template de test',
            'subject' => 'Bonjour {{professor.first_name}}',
            'body' => 'Rappel : {{event.name}} le {{event.date}} à {{event.start_time}} ({{event.location}}).',
        ]);

        $automation = Automation::create(array_merge([
            'name' => 'Automatisation de test',
            'enabled' => true,
            'trigger_key' => AutomationTriggerType::RegistrationCreated->value,
            'trigger_config' => null,
            'conditions' => null,
            'audience_type' => AutomationAudienceType::TriggeringProfessor->value,
            'audience_config' => null,
        ], $overrides));

        AutomationAction::create([
            'automation_id' => $automation->id,
            'type' => AutomationAction::TYPE_SEND_EMAIL,
            'config' => ['email_template_id' => $template->id],
            'position' => 0,
        ]);

        return $automation->fresh('actions');
    }

    public function test_registration_sends_email_to_the_professor(): void
    {
        Mail::fake();

        $this->makeAutomation();

        $professeur = User::factory()->create(['first_name' => 'Jean']);
        $event = Event::factory()->create(['name' => 'Portes ouvertes']);
        $admin = User::factory()->admin()->create();

        app(RegistrationService::class)->registerByAdmin($professeur, $event);

        Mail::assertSent(CustomTemplateMail::class, function (CustomTemplateMail $mail) use ($professeur) {
            return $mail->hasTo($professeur->email) && str_contains($mail->renderedSubject, 'Jean');
        });
    }

    public function test_registration_cancelled_sends_email_to_the_professor(): void
    {
        Mail::fake();

        $this->makeAutomation(['trigger_key' => AutomationTriggerType::RegistrationCancelled->value]);

        $professeur = User::factory()->create();
        $event = Event::factory()->create();
        $admin = User::factory()->admin()->create();

        $registration = app(RegistrationService::class)->registerByAdmin($professeur, $event);
        app(RegistrationService::class)->cancel($registration, $admin);

        Mail::assertSent(CustomTemplateMail::class, fn (CustomTemplateMail $mail) => $mail->hasTo($professeur->email));
    }

    public function test_condition_met_sends_email(): void
    {
        Mail::fake();

        $this->makeAutomation([
            'conditions' => ['groups' => [
                ['rules' => [['field' => 'event.registration_open', 'operator' => ConditionOperator::IsTrue->value, 'value' => null]]],
            ]],
        ]);

        $professeur = User::factory()->create();
        $event = Event::factory()->create(['registration_open' => true]);

        app(RegistrationService::class)->registerByAdmin($professeur, $event);

        Mail::assertSent(CustomTemplateMail::class);
    }

    public function test_condition_not_met_does_not_send_email(): void
    {
        Mail::fake();

        $this->makeAutomation([
            'conditions' => ['groups' => [
                ['rules' => [['field' => 'event.registration_open', 'operator' => ConditionOperator::IsTrue->value, 'value' => null]]],
            ]],
        ]);

        $professeur = User::factory()->create();
        $event = Event::factory()->create(['registration_open' => false]);

        app(RegistrationService::class)->registerByAdmin($professeur, $event);

        Mail::assertNothingSent();
    }

    public function test_or_condition_within_a_group(): void
    {
        Mail::fake();

        // (propose des stands OU registration_open == false) -- une seule
        // condition du groupe doit etre vraie.
        $this->makeAutomation([
            'conditions' => ['groups' => [
                ['rules' => [
                    ['field' => 'event.has_stands', 'operator' => ConditionOperator::IsTrue->value, 'value' => null],
                    ['field' => 'event.registration_open', 'operator' => ConditionOperator::IsFalse->value, 'value' => null],
                ]],
            ]],
        ]);

        $professeur = User::factory()->create();
        // Ne remplit QUE la seconde condition du groupe (registration_open
        // == false, aucun stand) : si le OU est mal implemente en ET, ce
        // test echoue.
        $event = Event::factory()->create(['registration_open' => false]);

        app(RegistrationService::class)->registerByAdmin($professeur, $event);

        Mail::assertSent(CustomTemplateMail::class);
    }

    public function test_and_condition_across_groups(): void
    {
        Mail::fake();

        // registration_open == true ET propose des stands -- les deux
        // groupes doivent etre vrais.
        $this->makeAutomation([
            'conditions' => ['groups' => [
                ['rules' => [['field' => 'event.registration_open', 'operator' => ConditionOperator::IsTrue->value, 'value' => null]]],
                ['rules' => [['field' => 'event.has_stands', 'operator' => ConditionOperator::IsTrue->value, 'value' => null]]],
            ]],
        ]);

        $professeur = User::factory()->create();
        $eventFailingSecondGroup = Event::factory()->create(['registration_open' => true]);

        app(RegistrationService::class)->registerByAdmin($professeur, $eventFailingSecondGroup);

        Mail::assertNothingSent();

        $eventPassingBoth = Event::factory()->create(['registration_open' => true]);
        $eventPassingBoth->stands()->create(['name' => 'Stand robotique']);
        app(RegistrationService::class)->registerByAdmin($professeur, $eventPassingBoth);

        Mail::assertSent(CustomTemplateMail::class);
    }

    public function test_time_based_reminder_excludes_cancelled_registrations(): void
    {
        Mail::fake();

        $automation = $this->makeAutomation([
            'trigger_key' => AutomationTriggerType::EventApproaching->value,
            'trigger_config' => ['delay_value' => 1, 'delay_unit' => 'hours', 'direction' => 'before'],
            'audience_type' => AutomationAudienceType::EventRegistrants->value,
        ]);

        $event = Event::factory()->create(['event_date' => now()->addMinutes(30)]);
        $admin = User::factory()->admin()->create();

        $active = User::factory()->create();
        $cancelled = User::factory()->create();

        app(RegistrationService::class)->registerByAdmin($active, $event);
        $cancelledRegistration = app(RegistrationService::class)->registerByAdmin($cancelled, $event);
        app(RegistrationService::class)->cancel($cancelledRegistration, $admin);

        $this->artisan('automations:run-time-based')->assertExitCode(0);

        Mail::assertSent(CustomTemplateMail::class, fn (CustomTemplateMail $mail) => $mail->hasTo($active->email));
        Mail::assertNotSent(CustomTemplateMail::class, fn (CustomTemplateMail $mail) => $mail->hasTo($cancelled->email));
    }

    public function test_scheduler_never_sends_the_same_reminder_twice(): void
    {
        Mail::fake();

        $this->makeAutomation([
            'trigger_key' => AutomationTriggerType::EventApproaching->value,
            'trigger_config' => ['delay_value' => 1, 'delay_unit' => 'hours', 'direction' => 'before'],
            'audience_type' => AutomationAudienceType::EventRegistrants->value,
        ]);

        $event = Event::factory()->create(['event_date' => now()->addMinutes(30)]);
        $professeur = User::factory()->create();
        app(RegistrationService::class)->registerByAdmin($professeur, $event);

        $this->artisan('automations:run-time-based');
        $this->artisan('automations:run-time-based');
        $this->artisan('automations:run-time-based');

        Mail::assertSentCount(1);
        $this->assertSame(1, AutomationRun::query()->where('status', AutomationRun::STATUS_SENT)->count());
    }

    public function test_email_variables_are_rendered_with_real_data(): void
    {
        Mail::fake();

        $this->makeAutomation();

        $professeur = User::factory()->create(['first_name' => 'Amina']);
        $event = Event::factory()->create(['name' => 'Conférence pédagogique', 'address' => 'Site de Namur']);

        app(RegistrationService::class)->registerByAdmin($professeur, $event);

        Mail::assertSent(CustomTemplateMail::class, function (CustomTemplateMail $mail) {
            return str_contains($mail->renderedSubject, 'Amina')
                && str_contains($mail->renderedBody, 'Conférence pédagogique')
                && str_contains($mail->renderedBody, 'Site de Namur')
                && ! str_contains($mail->renderedBody, '{{');
        });
    }

    public function test_no_recipients_does_not_create_a_failed_run(): void
    {
        Mail::fake();

        // Audience "groupe" sur un domaine sans aucun professeur -- le
        // professeur qui s'inscrit appartient a un AUTRE domaine, pour ne
        // pas se retrouver dedans par accident (choix aleatoire de la factory).
        $emptyDomain = Domain::create(['name' => 'Domaine vide']);
        $otherDomain = Domain::create(['name' => 'Autre domaine']);
        $this->makeAutomation([
            'audience_type' => AutomationAudienceType::ProfessorGroup->value,
            'audience_config' => ['domain_ids' => [$emptyDomain->id]],
        ]);

        $professeur = User::factory()->create(['domain_id' => $otherDomain->id]);
        $event = Event::factory()->create();

        app(RegistrationService::class)->registerByAdmin($professeur, $event);

        Mail::assertNothingSent();
        $this->assertSame(0, AutomationRun::query()->count());
    }

    public function test_professor_group_audience_matches_several_domains_or_sections(): void
    {
        Mail::fake();

        // Semantique OU : un professeur est inclus des qu'il correspond a
        // AU MOINS un des domaines/sections coches, meme si plusieurs sont
        // selectionnes a la fois (voir AudienceResolver::fromGroup()).
        $domainA = Domain::create(['name' => 'Domaine A']);
        $domainB = Domain::create(['name' => 'Domaine B']);
        $domainC = Domain::create(['name' => 'Domaine C']);
        $section = \App\Models\Section::create(['name' => 'Section C1', 'domain_id' => $domainC->id]);

        $this->makeAutomation([
            'trigger_key' => AutomationTriggerType::EventApproaching->value,
            'trigger_config' => ['delay_value' => 1, 'delay_unit' => 'hours', 'direction' => 'before'],
            'audience_type' => AutomationAudienceType::ProfessorGroup->value,
            'audience_config' => ['domain_ids' => [$domainA->id, $domainB->id], 'section_ids' => [$section->id]],
        ]);

        $inDomainA = User::factory()->create(['domain_id' => $domainA->id]);
        $inDomainCSection = User::factory()->create(['domain_id' => $domainC->id, 'section_id' => $section->id]);
        $unrelated = User::factory()->create(['domain_id' => $domainC->id, 'section_id' => null]);

        $event = Event::factory()->create(['event_date' => now()->addMinutes(30)]);
        $admin = User::factory()->admin()->create();
        app(RegistrationService::class)->registerByAdmin($inDomainA, $event);
        app(RegistrationService::class)->registerByAdmin($inDomainCSection, $event);
        app(RegistrationService::class)->registerByAdmin($unrelated, $event);

        $this->artisan('automations:run-time-based')->assertExitCode(0);

        Mail::assertSent(CustomTemplateMail::class, fn (CustomTemplateMail $mail) => $mail->hasTo($inDomainA->email));
        Mail::assertSent(CustomTemplateMail::class, fn (CustomTemplateMail $mail) => $mail->hasTo($inDomainCSection->email));
        Mail::assertNotSent(CustomTemplateMail::class, fn (CustomTemplateMail $mail) => $mail->hasTo($unrelated->email));
    }

    public function test_registration_trigger_with_a_delay_is_queued_instead_of_sent_immediately(): void
    {
        Mail::fake();
        // Ne fake QUE ce job precis : App\Jobs\SendAutomationEmailJob (envoi
        // du mail lui-meme) doit continuer a s'executer normalement (pilote
        // "sync" en tests) pour que les autres assertions Mail:: du fichier
        // restent valables si jamais il etait declenche par erreur ici.
        Queue::fake([RunDelayedAutomationJob::class]);

        $automation = $this->makeAutomation([
            'trigger_config' => ['delay_value' => 2, 'delay_unit' => 'hours'],
        ]);

        $professeur = User::factory()->create();
        $event = Event::factory()->create();

        app(RegistrationService::class)->registerByAdmin($professeur, $event);

        // Pas d'envoi immediat : l'automatisation est mise en file pour dans
        // 2 heures (voir Automation::blockTriggerDelaySeconds()).
        Mail::assertNothingSent();
        Queue::assertPushed(RunDelayedAutomationJob::class, function (RunDelayedAutomationJob $job) use ($automation) {
            return $job->automation->id === $automation->id;
        });
    }

    public function test_delayed_registration_automation_sends_when_the_job_eventually_runs(): void
    {
        Mail::fake();

        $automation = $this->makeAutomation([
            'trigger_config' => ['delay_value' => 1, 'delay_unit' => 'hours'],
        ]);

        $professeur = User::factory()->create();
        $event = Event::factory()->create();
        $registration = app(RegistrationService::class)->registerByAdmin($professeur, $event);

        Mail::assertNothingSent();

        // Simule le passage du planificateur qui execute le job differe :
        // les donnees relues sont celles a jour au moment de l'execution.
        (new RunDelayedAutomationJob(
            $automation->fresh('actions'),
            AutomationEngine::buildContext(registration: $registration->fresh())
        ))->handle(app(AutomationEngine::class));

        Mail::assertSent(CustomTemplateMail::class, fn (CustomTemplateMail $mail) => $mail->hasTo($professeur->email));
    }

    public function test_registration_trigger_without_a_delay_still_sends_immediately(): void
    {
        // Regression : le comportement par defaut (aucun trigger_config, ou
        // delai a 0) ne doit jamais passer par la file d'attente differee.
        Mail::fake();
        Queue::fake([RunDelayedAutomationJob::class]);

        $this->makeAutomation();

        $professeur = User::factory()->create();
        $event = Event::factory()->create();

        app(RegistrationService::class)->registerByAdmin($professeur, $event);

        Mail::assertSent(CustomTemplateMail::class, fn (CustomTemplateMail $mail) => $mail->hasTo($professeur->email));
        Queue::assertNotPushed(RunDelayedAutomationJob::class);
    }

    public function test_weekend_condition_blocks_emails_for_saturday_or_sunday_events(): void
    {
        Mail::fake();

        // "N'est pas en weekend" = champ booleen event.is_weekend + operateur
        // "est faux" (voir App\Support\Automation\ConditionFieldRegistry).
        $this->makeAutomation([
            'conditions' => ['groups' => [
                ['rules' => [['field' => 'event.is_weekend', 'operator' => ConditionOperator::IsFalse->value, 'value' => null]]],
            ]],
        ]);

        $professeur = User::factory()->create();
        $saturdayEvent = Event::factory()->create(['event_date' => '2026-09-12 10:00:00']); // samedi
        $mondayEvent = Event::factory()->create(['event_date' => '2026-09-14 10:00:00']); // lundi

        app(RegistrationService::class)->registerByAdmin($professeur, $saturdayEvent);
        Mail::assertNothingSent();

        app(RegistrationService::class)->registerByAdmin($professeur, $mondayEvent);
        Mail::assertSent(CustomTemplateMail::class);
    }

    public function test_email_job_has_a_retry_policy(): void
    {
        $job = new SendAutomationEmailJob('test@example.com', 'Sujet', 'Corps', null);

        $this->assertSame(3, $job->tries);
        $this->assertNotEmpty($job->backoff);
    }

    public function test_admin_can_create_an_automation_through_the_ui(): void
    {
        $admin = User::factory()->admin()->create();
        $template = EmailTemplate::create(['name' => 'Rappel', 'subject' => 'Sujet', 'body' => 'Corps']);

        $response = $this->actingAs($admin)->post(route('admin.mails.automatisations.store'), [
            'name' => 'Rappel 3h avant',
            'enabled' => '1',
            'trigger_key' => AutomationTriggerType::EventApproaching->value,
            'delay_value' => 3,
            'delay_unit' => 'hours',
            'direction' => 'before',
            'audience_type' => AutomationAudienceType::EventRegistrants->value,
            'email_template_id' => $template->id,
        ]);

        $response->assertRedirect(route('admin.mails.index'));
        $this->assertDatabaseHas('automations', [
            'name' => 'Rappel 3h avant',
            'trigger_key' => AutomationTriggerType::EventApproaching->value,
            'audience_type' => AutomationAudienceType::EventRegistrants->value,
        ]);

        $automation = Automation::where('name', 'Rappel 3h avant')->firstOrFail();
        $this->assertSame(3, $automation->delayValue());
        $this->assertSame('hours', $automation->delayUnit());
        $this->assertSame($template->id, $automation->actions->first()->email_template_id);
    }

    public function test_creating_an_automation_without_a_required_field_fails_validation(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.mails.automatisations.store'), [
            'name' => 'Règle incomplète',
            'trigger_key' => AutomationTriggerType::EventApproaching->value,
            // delay_value/delay_unit manquants alors qu'ils sont requis pour ce declencheur.
            'audience_type' => AutomationAudienceType::AllActiveProfessors->value,
        ]);

        $response->assertSessionHasErrors(['delay_value', 'delay_unit', 'email_template_id']);
        $this->assertDatabaseMissing('automations', ['name' => 'Règle incomplète']);
    }
}
