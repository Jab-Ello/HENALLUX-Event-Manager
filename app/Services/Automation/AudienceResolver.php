<?php

namespace App\Services\Automation;

use App\Enums\AutomationAudienceType;
use App\Models\User;
use App\Support\Automation\AddressListParser;
use Illuminate\Support\Collection;

/**
 * POUR QUI ? -- resout la liste effective de destinataires d'une
 * automatisation, a partir de son audience (voir App\Models\Automation) et
 * du contexte du declenchement. Toujours calculee au moment de l'envoi
 * (jamais figee a l'avance), sauf SpecificProfessors/CustomAddresses qui
 * sont par nature des listes explicites -- exactement comme l'ancien
 * MailTemplateService::resolveRecipients() (aujourd'hui remplace), mais
 * decouplee du declencheur.
 *
 * @return Collection<int, array{email: string, user: ?User}>
 */
class AudienceResolver
{
    public function resolve(AutomationAudienceType $type, array $config, array $context): Collection
    {
        return match ($type) {
            AutomationAudienceType::TriggeringProfessor => $this->fromUser($context['professor'] ?? null),

            AutomationAudienceType::EventOrganizer => $this->fromUser($context['event']?->creator),

            AutomationAudienceType::EventRegistrants => $context['event']
                ? $context['event']->activeRegistrations()->with('user')->get()->pluck('user')
                    ->filter()
                    ->map(fn (User $user) => ['email' => $user->email, 'user' => $user])
                : collect(),

            AutomationAudienceType::AllActiveProfessors => User::query()
                ->professeurs()
                ->whereHas('activeRegistrations')
                ->orderBy('last_name')->orderBy('first_name')
                ->get()
                ->map(fn (User $user) => ['email' => $user->email, 'user' => $user]),

            AutomationAudienceType::ProfessorGroup => $this->fromGroup($config),

            AutomationAudienceType::SpecificProfessors => User::query()
                ->whereIn('id', $config['user_ids'] ?? [])
                ->get()
                ->map(fn (User $user) => ['email' => $user->email, 'user' => $user]),

            AutomationAudienceType::CustomAddresses => collect(
                AddressListParser::parse($config['addresses'] ?? '')
            )->map(fn (array $parsed) => ['email' => $parsed['email'], 'user' => null])->values(),
        };
    }

    /**
     * @return Collection<int, array{email: string, user: ?User}>
     */
    private function fromUser(?User $user): Collection
    {
        return $user ? collect([['email' => $user->email, 'user' => $user]]) : collect();
    }

    /**
     * Plusieurs domaines et/ou plusieurs sections peuvent etre choisis à la
     * fois -- l'un ou l'autre suffit pour qu'un professeur soit inclus (même
     * semantique OU que Event::isEligible(), déjà utilisée ailleurs dans
     * l'appli pour cibler par domaine/section). Sans aucune selection (config
     * vide ou mal formee), on ne renvoie personne plutot que tous les
     * professeurs.
     *
     * @return Collection<int, array{email: string, user: ?User}>
     */
    private function fromGroup(array $config): Collection
    {
        $domainIds = $config['domain_ids'] ?? [];
        $sectionIds = $config['section_ids'] ?? [];

        if (empty($domainIds) && empty($sectionIds)) {
            return collect();
        }

        return User::query()
            ->professeurs()
            ->where(function ($query) use ($domainIds, $sectionIds) {
                $query->when(! empty($domainIds), fn ($q) => $q->orWhereIn('domain_id', $domainIds))
                    ->when(! empty($sectionIds), fn ($q) => $q->orWhereIn('section_id', $sectionIds));
            })
            ->orderBy('last_name')->orderBy('first_name')
            ->get()
            ->map(fn (User $user) => ['email' => $user->email, 'user' => $user]);
    }
}
