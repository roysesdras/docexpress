<?php

declare(strict_types=1);

namespace App\Documents;

use App\Documents\Administrative\AdminLetterDocument;
use App\Documents\Administrative\InternshipLetterDocument;
use App\Documents\Administrative\JobLetterDocument;
use App\Documents\Administrative\ServiceOfferDocument;
use App\Documents\Commercial\InvoiceDocument;
use App\Documents\Commercial\PurchaseOrderDocument;
use App\Documents\Commercial\QuoteDocument;
use App\Documents\Commercial\ReceiptDocument;
use App\Documents\Organizational\MeetingReportDocument;
use App\Documents\Organizational\MinutesPvDocument;

final class DocumentRegistry
{
    /** @var array<string, DocumentTypeInterface> */
    private array $types = [];

    public function __construct()
    {
        // Phase 1 : Commerciaux
        $this->register(new QuoteDocument());
        $this->register(new InvoiceDocument());
        $this->register(new ReceiptDocument());
        $this->register(new PurchaseOrderDocument());

        // Phase 2 : Administratifs et pro
        $this->register(new InternshipLetterDocument());
        $this->register(new JobLetterDocument());
        $this->register(new AdminLetterDocument());
        $this->register(new ServiceOfferDocument());

        // Phase 2 : Associatifs et réunions
        $this->register(new MinutesPvDocument());
        $this->register(new MeetingReportDocument());
    }

    public function register(DocumentTypeInterface $doc): void
    {
        $this->types[$doc->type()] = $doc;
    }

    public function get(string $type): ?DocumentTypeInterface
    {
        return $this->types[$type] ?? null;
    }

    /**
     * @return array<string, DocumentTypeInterface>
     */
    public function all(): array
    {
        return $this->types;
    }

    /**
     * @return array<string, list<DocumentTypeInterface>>
     */
    public function groupedByCategory(): array
    {
        $groups = [
            'commercial' => [],
            'administrative' => [],
            'organizational' => [],
        ];
        foreach ($this->types as $doc) {
            $groups[$doc->category()][] = $doc;
        }
        return $groups;
    }
}
