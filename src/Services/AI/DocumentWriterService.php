<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Documents\DocumentTypeInterface;
use Throwable;

final class DocumentWriterService
{
    public function isConfigured(): bool
    {
        return trim((string) config('ai.api_key', '')) !== '';
    }

    /**
     * Génère ou reformule le corps d'un document rédactionnel.
     * En l'absence de clé API ou en cas d'erreur réseau, retourne un modèle structuré propre.
     *
     * @param array<string, mixed> $context
     * @return array{
     *     body: string,
     *     used_ai: bool,
     *     provider: ?string,
     *     model: ?string,
     *     prompt_tokens: ?int,
     *     completion_tokens: ?int,
     *     notice: ?string
     * }
     */
    public function draft(DocumentTypeInterface $docType, array $context): array
    {
        $provider = $this->resolveProvider();
        if ($provider === null) {
            return [
                'body' => $this->buildStructuredFallback($docType, $context),
                'used_ai' => false,
                'provider' => null,
                'model' => null,
                'prompt_tokens' => null,
                'completion_tokens' => null,
                'notice' => 'Modèle structuré généré localement (aucune clé API IA configurée dans .env).',
            ];
        }

        $isFormalLetter = in_array($docType->type(), ['internship_letter', 'job_letter', 'admin_letter'], true);
        $isPv = $docType->type() === 'minutes_pv';

        $systemRules = [
            'Tu es un rédacteur professionnel francophone.',
            'Rédige uniquement le corps du document demandé, en français clair, formel et directement exploitable.',
            'Règles strictes :',
            '- N\'invente jamais de chiffres, dates, résultats de votes ou noms absents du contexte.',
            '- N\'utilise aucun emoji ni aucun tiret cadratin.',
            '- Ne mets pas de balises Markdown (pas de **, pas de #). Utilise des paragraphes nets et des tirets simples si besoin.',
        ];
        if ($isFormalLetter) {
            $systemRules[] = '- Ne répète jamais les coordonnées de l\'émetteur, ni celles du destinataire, ni la ligne Objet, ni le lieu et la date, ni le nom de signature en bas : ils sont déjà placés automatiquement sur la lettre.';
            $systemRules[] = '- Commence directement par la formule d\'appel (ex. Madame, Monsieur,) et termine par la formule de politesse finale.';
        } elseif ($isPv) {
            $systemRules[] = '- Adopte un ton strictement neutre, fidèle et objectif à valeur probante (sans jugement ni opinion personnelle).';
            $systemRules[] = '- Ne répète pas le bloc en-tête, ni la liste complète des présents/absents, ni les signatures en bas : ils sont déjà générés automatiquement dans le modèle officiel du PV.';
            $systemRules[] = '- Structure le texte clairement : 1. Ouverture de la séance et constatation du quorum, 2. Examen point par point de l\'ordre du jour (résumé des débats, résolutions adoptées et résultats exacts des votes s\'ils sont fournis), 3. Clôture de la séance.';
        }

        $systemPrompt = implode("\n", $systemRules);

        $lines = [
            'Type de document : ' . $docType->label(),
            'Objet : ' . ($context['title'] ?? ''),
            'Destinataire / Organisation : ' . ($context['recipient_name'] ?? 'Non précisé'),
            'Ton souhaité : ' . ($context['tone'] ?? 'Formel et professionnel'),
        ];
        if ($isPv) {
            foreach ([
                'meeting_type' => 'Type de réunion',
                'location' => 'Lieu',
                'start_time' => 'Heure d\'ouverture',
                'end_time' => 'Heure de clôture',
                'president_name' => 'Président de séance',
                'secretary_name' => 'Secrétaire de séance',
                'quorum_info' => 'Quorum',
                'participants' => 'Présents',
                'absents' => 'Absents',
                'proxies' => 'Procurations',
                'agenda' => 'Ordre du jour',
            ] as $field => $label) {
                $val = trim((string) ($context[$field] ?? ''));
                if ($val !== '') {
                    $lines[] = $label . ' : ' . $val;
                }
            }
        }
        $lines[] = 'Points clés / notes de séance fournis :';
        $lines[] = (string) ($context['key_points'] ?? '');
        if (!empty($context['existing_body'])) {
            $lines[] = 'Texte existant à améliorer :';
            $lines[] = (string) $context['existing_body'];
        }

        try {
            $result = $provider->generate($systemPrompt, implode("\n", $lines));
            return [
                'body' => str_replace('—', '-', $result['text']),
                'used_ai' => true,
                'provider' => $provider->name(),
                'model' => $provider->model(),
                'prompt_tokens' => $result['prompt_tokens'],
                'completion_tokens' => $result['completion_tokens'],
                'notice' => null,
            ];
        } catch (Throwable $e) {
            error_log('[DocumentWriterService] ' . $e->getMessage());
            return [
                'body' => $this->buildStructuredFallback($docType, $context),
                'used_ai' => false,
                'provider' => null,
                'model' => null,
                'prompt_tokens' => null,
                'completion_tokens' => null,
                'notice' => 'Le service de rédaction IA est momentanément indisponible. Un modèle structuré a été préparé pour vous.',
            ];
        }
    }

    private function resolveProvider(): ?AiProviderInterface
    {
        $apiKey = trim((string) config('ai.api_key', ''));
        if ($apiKey === '') {
            return null;
        }

        $provider = strtolower(trim((string) config('ai.provider', 'gemini')));
        $model = trim((string) config('ai.model', 'gemini-3.5-flash-lite'));
        $timeout = (int) config('ai.timeout', 25);

        return match ($provider) {
            'openai' => new OpenAiProvider($apiKey, $model ?: 'gpt-4o-mini', $timeout),
            'mistral' => new MistralProvider($apiKey, $model ?: 'mistral-small-latest', $timeout),
            default => new GeminiProvider($apiKey, $model ?: 'gemini-3.5-flash-lite', $timeout),
        };
    }

    /**
     * @param array<string, mixed> $context
     */
    private function buildStructuredFallback(DocumentTypeInterface $docType, array $context): string
    {
        $recipient = trim((string) ($context['recipient_name'] ?? '')) ?: 'Madame, Monsieur';
        $points = trim((string) ($context['key_points'] ?? ''));
        $pointsBlock = $points !== '' ? $points : "Précisez ici les éléments principaux de votre demande ou de votre réunion.";

        return match ($docType->type()) {
            'internship_letter' => "Madame, Monsieur,\n\nActuellement à la recherche d'un stage formateur, je me permets de vous soumettre ma candidature au sein de votre structure.\n\n{$pointsBlock}\n\nRigoureux et motivé, je serais ravi de mettre mes compétences au service de votre équipe et d'échanger avec vous lors d'un entretien à votre convenance.\n\nJe vous prie d'agréer, Madame, Monsieur, l'expression de mes salutations distinguées.",
            'job_letter' => "Madame, Monsieur,\n\nJe vous adresse ma candidature pour le poste mentionné en objet au sein de votre organisation.\n\n{$pointsBlock}\n\nDisponible pour un entretien afin de vous présenter mon parcours plus en détail, je reste à votre entière disposition.\n\nVeuillez agréer, Madame, Monsieur, l'expression de ma considération distinguée.",
            'admin_letter' => "Madame, Monsieur,\n\nPar la présente, j'ai l'honneur de porter à votre attention la demande indiquée en objet.\n\n{$pointsBlock}\n\nJe reste à votre disposition pour tout complément d'information ou pièce justificative nécessaire au traitement de ce dossier.\n\nJe vous prie d'agréer, Madame, Monsieur, l'expression de ma haute considération.",
            'service_offer' => "Madame, Monsieur,\n\nSuite à nos échanges, nous avons le plaisir de vous présenter notre offre de services adaptée à vos besoins.\n\nPrésentation de la prestation :\n{$pointsBlock}\n\nMéthodologie et délais :\nNous assurons un accompagnement complet avec un suivi régulier jusqu'à la livraison finale.\n\nNous restons à votre disposition pour ajuster cette proposition et démarrer notre collaboration.",
            'minutes_pv' => "1. Ouverture de la séance\nLa séance est ouverte conformément à l'ordre du jour communiqué aux membres.\n\n2. Points examinés et décisions arrêtées\n{$pointsBlock}\n\n3. Clôture\nL'ordre du jour étant épuisé, la séance est levée. Le présent procès-verbal est établi pour servir et valoir ce que de droit.",
            'meeting_report' => "1. Contexte et participants\nDestinataire / Groupe : {$recipient}\n\n2. Synthèse des échanges\n{$pointsBlock}\n\n3. Plan d'actions et prochaines étapes\n- Action 1 : responsable et échéance à confirmer.\n- Action 2 : point de suivi prévu à la prochaine réunion.",
            default => "{$pointsBlock}",
        };
    }
}
